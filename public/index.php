<?php
session_start();
date_default_timezone_set('Asia/Phnom_Penh');

// Log errors without exposing PHP notices/deprecations in the UI
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/models/Database.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/ScheduleController.php';
require_once __DIR__ . '/../app/controllers/InventoryController.php';
require_once __DIR__ . '/../app/controllers/POSController.php';
require_once __DIR__ . '/../app/controllers/SettingsController.php';
require_once __DIR__ . '/../app/controllers/ReportController.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/controllers/SaleController.php';
require_once __DIR__ . '/../app/controllers/MobileController.php';
require_once __DIR__ . '/../app/models/Event.php';
require_once __DIR__ . '/../app/models/Product.php';
require_once __DIR__ . '/../app/models/Transaction.php';
require_once __DIR__ . '/../app/models/Setting.php';
require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/helpers/TelegramHelper.php';

require_once __DIR__ . '/../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$exchangeRate = 4000;
if (class_exists('Setting')) {
    $settingModel = new Setting();
    $er = $settingModel->getValue('exchange_rate');
    if ($er) $exchangeRate = (int)$er;
}

// Create default super admin if no users exist
$userModel = new User();
$users = $userModel->getAll();
if (empty($users)) {
    $userModel->create('superadmin', 'admin123', 'super_admin');
}

$action = $_GET['action'] ?? 'dashboard';

// Check authentication
if (!isset($_SESSION['user']) && $action !== 'login' && $action !== 'book_table' && $action !== 'process_booking') {
    $ajaxActions = ['get_shift_summary', 'checkout', 'return_transaction', 'close_shift', 'open_shift'];
    if (in_array($action, $ajaxActions)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Session expired']);
        exit;
    } else {
        header('Location: ?action=login');
        exit;
    }
}

 // Fix permissions for pos users if empty
 if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'pos' && empty($_SESSION['user']['sidebar_permissions'])) {
     $userModel = new User();
     $defaultPerms = [];

     // getDefaultPermissions is private; use Reflection to invoke it safely
     if (method_exists($userModel, 'getDefaultPermissions')) {
         try {
             $rm = new ReflectionMethod($userModel, 'getDefaultPermissions');
             $result = $rm->invoke($userModel, 'pos');
             if (is_array($result)) {
                 $defaultPerms = $result;
             }
         } catch (ReflectionException $e) {
             // leave defaults as empty array on failure
         }
     }

     $_SESSION['user']['sidebar_permissions'] = $defaultPerms;
     $userModel->updatePermissions($_SESSION['user']['id'], $defaultPerms);
 }

// Check permissions
if (isset($_SESSION['user']) && $_SESSION['user']['role'] !== 'super_admin') {
    $allowedActions = $_SESSION['user']['sidebar_permissions'] ?? [];
    $actionPerms = [
        'schedule' => 'schedule',
        'inventory' => 'inventory',
        'categories' => 'inventory',
        'report' => 'inventory',
        'pos' => 'pos',
        'settings' => 'settings',
        'users' => 'users',
        'create_user' => 'users',
        'edit_user' => 'users',
        'toggle_user' => 'users',
        'delete_user' => 'users',
        'add_product' => 'inventory',
        'edit_product' => 'inventory',
        'delete_product' => 'inventory',
        'add_category' => 'inventory',
        'edit_category' => 'inventory',
        'delete_category' => 'inventory',
        'checkout' => 'pos',
        'return_transaction' => 'pos',
        'update_stock' => 'inventory',
        'sell' => 'pos',
        'edit_event' => 'schedule',
        'delete_event' => 'schedule',
        'add_event' => 'schedule',
        'add_table' => 'schedule',
        'edit_table' => 'schedule',
        'delete_table' => 'schedule',
        'start_table' => 'schedule',
        'stop_table' => 'schedule',
        'cancel_booking' => 'schedule',
        'shift_report' => 'schedule',
        'table_list' => 'schedule',
        'delete_table_sale' => 'schedule',
        'shift_close_receipt' => 'schedule',
        'print_table_sale_receipt' => 'schedule',
        'sale_report' => 'pos',
        'sales_report_full' => 'pos',
        'sales_transaction' => 'pos',
        'invoice' => 'pos',
        'invoice_detail' => 'pos',
    ];
    $required = $actionPerms[$action] ?? null;
    if ($required && !in_array($required, $allowedActions)) {
        header('Location: ?action=dashboard');
        exit;
    }
}

// Handle logout
if ($action == 'logout') {
    session_destroy();
    header('Location: ?action=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'login') {
        $userModel = new User();
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $user = $userModel->authenticate($username, $password);
        if ($user) {
            $_SESSION['user'] = $user;
            header('Location: ?action=dashboard');
            exit;
        } else {
            header('Location: ?action=login&error=1');
            exit;
        }
    }
    if ($action == 'add_event') {
        $eventModel = new Event();
        $eventModel->add($_POST['name'], $_POST['date'], $_POST['description']);
        header('Location: ?action=dashboard');
        exit;
    } elseif ($action == 'edit_event') {
        $eventModel = new Event();
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $date = trim($_POST['date'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($id > 0 && $name !== '') {
            $eventModel->update($id, $name, $date, $description);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'delete_event') {
        $eventModel = new Event();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $eventModel->delete($id);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'add_player') {
        // legacy player handlers removed
    } elseif ($action == 'add_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        require_once __DIR__ . '/../app/models/Setting.php';
        $tableModel = new GameTable();
        $setting = new Setting();
        $id = intval($_POST['id'] ?? 0);
        $sport = trim($_SESSION['schedule_session']['sport_type'] ?? 'football');
        $customerName = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $start_time = trim($_POST['start_time'] ?? '');
        $end_time = trim($_POST['end_time'] ?? '');
        $day_type = trim($_SESSION['schedule_session']['day_type'] ?? 'normal');
        $table_number = intval($_POST['table_number'] ?? 0);
        $shift_id = intval($_SESSION['schedule_session']['shift_id'] ?? 0);
        $shift_type = trim($_POST['shift_type'] ?? '');
        // For POS users, if no session, use defaults
        if ($_SESSION['user']['role'] === 'pos' && !isset($_SESSION['schedule_session'])) {
            $sport = 'football';
            $day_type = 'normal';
            $shift_id = 0;
            // Try to get current active shift
            require_once __DIR__ . '/../app/models/SportsShift.php';
            $shiftModel = new SportsShift();
            $activeShifts = $shiftModel->getActive();
            if (!empty($activeShifts)) {
                $shift_id = $activeShifts[0]['id'];
            }
        }
        // If still no shift_id, try to get current active shift for any user
        if (empty($shift_id)) {
            require_once __DIR__ . '/../app/models/SportsShift.php';
            $shiftModel = new SportsShift();
            $activeShifts = $shiftModel->getActive();
            if (!empty($activeShifts)) {
                $shift_id = $activeShifts[0]['id'];
            }
        }
        if ($start_time && $end_time) {
            $start = strtotime($start_time);
            $end = strtotime($end_time);
            $minutes = round(($end - $start) / 60);
            $durationHours = $minutes / 60.0;
        } else {
            $minutes = 60; // default 1 hour
            $durationHours = 1.0;
        }
        // Validate times within shift
        if (empty($shift_type)) {
            header('Location: ?action=schedule&error=1');
            exit;
        }
        if ($shift_type == 'morning') {
            if ($start_time < '06:00' || $end_time > '16:00') {
                header('Location: ?action=schedule&error=3');
                exit;
            }
        } elseif ($shift_type == 'afternoon') {
            if ($start_time < '16:00' || $end_time > '18:00') {
                header('Location: ?action=schedule&error=4');
                exit;
            }
        }
        $tableName = $setting->getValue('table_name_' . $table_number) ?: 'Table ' . $table_number;
        // Determine table type based on number mappings first, then name
        $tableType = 'small';
        
        // Check number mappings (use defaults if not set)
        $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
        $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
        $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
        
        $smallList = array_map('intval', explode(',', $smallNumbers));
        $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
        $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
        
        if (in_array($table_number, $smallList)) {
            $tableType = 'small';
        } elseif (in_array($table_number, $bigBackList)) {
            $tableType = 'big_back';
        } elseif (in_array($table_number, $bigFrontList)) {
            $tableType = 'big_front';
        }
        
        // Name-based detection can override number mapping
        if (strpos($tableName, 'ធំ') !== false) {
            if (strpos($tableName, 'ក្រោយ') !== false) {
                $tableType = 'big_back';
            } elseif (strpos($tableName, 'មុខ') !== false) {
                $tableType = 'big_front';
            } else {
                $tableType = 'big_back';
            }
        }
        if ($id == 0) {
            $newId = $tableModel->add($sport, $tableName, $minutes, $day_type, $table_number, $start_time, $shift_id, $durationHours, $tableType, $shift_type);
            if ($newId) {
                $db = Database::getInstance()->getConnection();
                // Persist booked details if provided
                if ($customerName !== '') {
                    $stmt = $db->prepare("UPDATE game_tables SET booked_by = ?, phone = ?, status = 'booked', booked_at = NOW() WHERE id = ?");
                    $stmt->bind_param('ssi', $customerName, $phone, $newId);
                    $stmt->execute();
                    $stmt->close();
                }

                // Persist pricing snapshot using 0.5h blocks for original booking
                $dayTypeStr = ($day_type === 'holiday') ? 'weekend' : $day_type;
                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shift_type;
                $pricePerHour = $setting->getValue($priceKey);
                if (empty($pricePerHour)) {
                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                    $basePrice = $setting->getValue($basePriceKey);
                    if (empty($basePrice)) {
                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                        $basePrice = ($day_type === 'weekend') ? $weekendPrice : (($day_type === 'holiday') ? $holidayPrice : $normalPrice);
                    }
                    $shiftMultiplier = 1.0;
                    if ($shift_type === 'afternoon') $shiftMultiplier = 1.5;
                    elseif ($shift_type === 'night') $shiftMultiplier = 2.0;
                    $pricePerHour = $basePrice * $shiftMultiplier;
                }
                $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                if ($bookingCurrency === 'riel') {
                    $pricePerHour *= ($setting->getValue('exchange_rate') ?? 4000);
                }
                // Compute original price minute-by-minute from provided start/end to respect shift boundaries
                $originalPrice = 0.0;
                if (!empty($start_time) && !empty($end_time)) {
                    $startTs = strtotime('2000-01-01 ' . $start_time . ':00');
                    $endTs = strtotime('2000-01-01 ' . $end_time . ':00');
                    if ($endTs > $startTs) {
                        $cur = $startTs;
                        while ($cur < $endTs) {
                            $hr = intval(date('H', $cur));
                            $curShift = ($hr >= 6 && $hr < 16) ? 'morning' : (($hr >= 16 && $hr < 18) ? 'afternoon' : 'night');
                            $curKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $curShift;
                            $curPerHour = $setting->getValue($curKey);
                            if (empty($curPerHour)) {
                                $baseKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                $base = $setting->getValue($baseKey);
                                if (empty($base)) {
                                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                    $base = ($day_type === 'weekend') ? $weekendPrice : (($day_type === 'holiday') ? $holidayPrice : $normalPrice);
                                }
                                $mult = ($curShift === 'afternoon') ? 1.5 : (($curShift === 'night') ? 2.0 : 1.0);
                                $curPerHour = $base * $mult;
                            }
                            if ($bookingCurrency === 'riel') { $curPerHour *= ($setting->getValue('exchange_rate') ?? 4000); }
                            $originalPrice += $curPerHour / 60.0;
                            $cur += 60;
                        }
                    }
                } else {
                    // Fallback to minutes-based blocks when times are missing
                    $originalBlocks = round(($minutes / 60.0) * 2) / 2;
                    $originalPrice = $pricePerHour * $originalBlocks;
                }
                $addedPrice = 0.0;
                $discount = floatval($_POST['discount'] ?? 0);
                $totalPrice = $originalPrice + $addedPrice - $discount;
                if ($totalPrice < 0) $totalPrice = 0;
                $stmt2 = $db->prepare("UPDATE game_tables SET original_price = ?, added_price = ?, total_price = ?, discount = ? WHERE id = ?");
                $stmt2->bind_param('ddddi', $originalPrice, $addedPrice, $totalPrice, $discount, $newId);
                $stmt2->execute();
                $stmt2->close();

                // Telegram Notification for Booking
                $variables = [
                    'table_name' => $tableName ?: 'Unknown',
                    'customer_name' => $customerName ?: 'N/A',
                    'phone' => $phone ?: 'N/A',
                    'booking_date' => date('Y-m-d'),
                    'start_time' => $start_time ?: '--:--',
                    'duration' => round($minutes / 60, 1),
                    'total_price' => number_format($totalPrice, 2),
                    'currency' => strtoupper($setting->getValue('table_booking_currency') ?? 'usd')
                ];
                $default = "📦 <b>ការកក់តារាងថ្មី</b>\n🏟️ តារាង: {table_name}\n👤 អតិថិជន: {customer_name}\n📞 ទូរស័ព្ទ: {phone}\n📅 ថ្ងៃកក់: {booking_date}\n⏰ ម៉ោងលេង: {start_time}\n⏱️ រយៈពេល: {duration} ម៉ោង\n💰 តម្លៃសរុប: {total_price} {currency}";
                TelegramHelper::sendTemplated('booking', $variables, $default);
            } else {
                $_SESSION['error'] = 'Failed to add table. Please check the details and try again.';
                header('Location: ?action=schedule');
                exit;
            }
        } elseif ($id > 0 && $customerName !== '') {
            // Determine table type based on name for update
            $updateTableType = 'small';
            if (strpos($tableName, 'ធំ') !== false) {
                if (strpos($tableName, 'ក្រោយ') !== false) {
                    $updateTableType = 'big_back';
                } elseif (strpos($tableName, 'មុខ') !== false) {
                    $updateTableType = 'big_front';
                } else {
                    $updateTableType = 'big_back';
                }
            }
            $tableModel->update($id, $sport, $tableName, $minutes, $day_type, $start_time, $shift_id, $durationHours, $updateTableType, $shift_type);
            // Update booked details if editing
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE game_tables SET booked_by = ?, phone = ? WHERE id = ?");
            $stmt->bind_param('ssi', $customerName, $phone, $id);
            $stmt->execute();
            $stmt->close();
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'edit_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        require_once __DIR__ . '/../app/models/Setting.php';
        $tableModel = new GameTable();
        $setting = new Setting();
        $id = intval($_POST['id'] ?? 0);
        $sport_type = trim($_POST['sport_type'] ?? 'football');
        $name = trim($_POST['name'] ?? '');
        $start_time = trim($_POST['start_time'] ?? '');
        $end_time = trim($_POST['end_time'] ?? '');
        $day_type = trim($_POST['day_type'] ?? 'normal');
        $shift_id = intval($_POST['shift_id'] ?? 0);
        $shift_type = trim($_POST['shift_type'] ?? 'morning');
        $table_number = intval($_POST['table_number'] ?? 0);
        if ($id > 0 && $name !== '' && $start_time !== '' && $end_time !== '') {
            $start = strtotime($start_time);
            $end = strtotime($end_time);
            $minutes = round(($end - $start) / 60);
            $durationHours = $minutes / 60.0;
            // Determine table type based on number mappings first, then name
            $editTableType = 'small';
            
            // Check number mappings (use defaults if not set)
            $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
            $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
            $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
            
            $smallList = array_map('intval', explode(',', $smallNumbers));
            $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
            $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
            
            if (in_array($table_number, $smallList)) {
                $editTableType = 'small';
            } elseif (in_array($table_number, $bigBackList)) {
                $editTableType = 'big_back';
            } elseif (in_array($table_number, $bigFrontList)) {
                $editTableType = 'big_front';
            }
            
            // Name-based detection can override number mapping
            if (strpos($name, 'ធំ') !== false) {
                if (strpos($name, 'ក្រោយ') !== false) {
                    $editTableType = 'big_back';
                } elseif (strpos($name, 'មុខ') !== false) {
                    $editTableType = 'big_front';
                } else {
                    $editTableType = 'big_back';
                }
            }
            $tableModel->update($id, $sport_type, $name, $minutes, $day_type, $start_time, $shift_id, $durationHours, $editTableType, $shift_type);
            
            // Recalculate and update pricing with discount
            $dayTypeStr = ($day_type === 'holiday') ? 'weekend' : $day_type;
            $priceKey = 'table_price_' . $editTableType . '_' . $dayTypeStr . '_' . $shift_type;
            $pricePerHour = $setting->getValue($priceKey);
            if (empty($pricePerHour)) {
                $basePriceKey = 'table_price_' . $editTableType . '_' . $dayTypeStr . '_morning';
                $basePrice = $setting->getValue($basePriceKey);
                if (empty($basePrice)) {
                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                    $basePrice = ($day_type === 'weekend') ? $weekendPrice : (($day_type === 'holiday') ? $holidayPrice : $normalPrice);
                }
                $shiftMultiplier = 1.0;
                if ($shift_type === 'afternoon') $shiftMultiplier = 1.5;
                elseif ($shift_type === 'night') $shiftMultiplier = 2.0;
                $pricePerHour = $basePrice * $shiftMultiplier;
            }
            $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
            if ($bookingCurrency === 'riel') {
                $pricePerHour *= ($setting->getValue('exchange_rate') ?? 4000);
            }
            // Compute original price minute-by-minute from provided start/end
            $originalPrice = 0.0;
            if (!empty($start_time) && !empty($end_time)) {
                $startTs = strtotime('2000-01-01 ' . $start_time . ':00');
                $endTs = strtotime('2000-01-01 ' . $end_time . ':00');
                if ($endTs > $startTs) {
                    $cur = $startTs;
                    while ($cur < $endTs) {
                        $hr = intval(date('H', $cur));
                        $curShift = ($hr >= 6 && $hr < 16) ? 'morning' : (($hr >= 16 && $hr < 18) ? 'afternoon' : 'night');
                        $curKey = 'table_price_' . $editTableType . '_' . $dayTypeStr . '_' . $curShift;
                        $curPerHour = $setting->getValue($curKey);
                        if (empty($curPerHour)) {
                            $baseKey = 'table_price_' . $editTableType . '_' . $dayTypeStr . '_morning';
                            $base = $setting->getValue($baseKey);
                            if (empty($base)) {
                                $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                $base = ($day_type === 'weekend') ? $weekendPrice : (($day_type === 'holiday') ? $holidayPrice : $normalPrice);
                            }
                            $mult = ($curShift === 'afternoon') ? 1.5 : (($curShift === 'night') ? 2.0 : 1.0);
                            $curPerHour = $base * $mult;
                        }
                        if ($bookingCurrency === 'riel') { $curPerHour *= ($setting->getValue('exchange_rate') ?? 4000); }
                        $originalPrice += $curPerHour / 60.0;
                        $cur += 60;
                    }
                }
            } else {
                // Fallback to minutes-based blocks when times are missing
                $originalBlocks = round(($minutes / 60.0) * 2) / 2;
                $originalPrice = $pricePerHour * $originalBlocks;
            }
            
            // Get existing added_price
            $existingTable = $tableModel->getById($id);
            $addedPrice = floatval($existingTable['added_price'] ?? 0);
            
            $discount = floatval($_POST['discount'] ?? 0);
            $totalPrice = $originalPrice + $addedPrice - $discount;
            if ($totalPrice < 0) $totalPrice = 0;
            
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE game_tables SET original_price = ?, total_price = ?, discount = ? WHERE id = ?");
            $stmt->bind_param('dddi', $originalPrice, $totalPrice, $discount, $id);
            $stmt->execute();
            $stmt->close();
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'delete_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->delete($id);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'add_table_time') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $tableId = intval($_POST['table_id'] ?? 0);
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $shiftId = intval($_POST['shift_id'] ?? 0);
        if ($tableId > 0 && $startTime && $endTime) {
            $tableModel->addTableTime($tableId, $startTime, $endTime, $shiftId ?: null);
            // Recompute pricing snapshot and persist to game_tables
            require_once __DIR__ . '/../app/models/Setting.php';
            $setting = new Setting();
            $tableModel = new GameTable();
            $table = $tableModel->getById($tableId);
            if ($table) {
                $dayTypeStr = ($table['day_type'] === 'holiday') ? 'weekend' : $table['day_type'];
                $tableType = $table['table_type'] ?? 'small';
                $shiftType = $table['shift_type'] ?? 'morning';
                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shiftType;
                $pricePerHour = $setting->getValue($priceKey);
                if (empty($pricePerHour)) {
                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                    $basePrice = $setting->getValue($basePriceKey);
                    if (empty($basePrice)) {
                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                        $basePrice = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                    }
                    $shiftMultiplier = 1.0;
                    if ($shiftType === 'afternoon') $shiftMultiplier = 1.5;
                    elseif ($shiftType === 'night') $shiftMultiplier = 2.0;
                    $pricePerHour = $basePrice * $shiftMultiplier;
                }
                $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                if ($bookingCurrency === 'riel') {
                    $pricePerHour *= ($setting->getValue('exchange_rate') ?? 4000);
                }
                $originalBlocks = round((($table['minutes'] ?? 0) / 60.0) * 2) / 2;
                $originalPrice = $pricePerHour * $originalBlocks;

                // Compute added times blocks and price
                $tstart = strtotime($startTime);
                $tend = strtotime($endTime);
                $addedMinutes = max(0, round(($tend - $tstart) / 60));
                // determine shift for added time
                $timeStartHour = intval(date('H', $tstart));
                if ($timeStartHour >= 6 && $timeStartHour < 16) $timeShiftType = 'morning';
                elseif ($timeStartHour >= 16 && $timeStartHour < 18) $timeShiftType = 'afternoon';
                else $timeShiftType = 'night';
                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                $timePricePerHour = $setting->getValue($timePriceKey);
                if (empty($timePricePerHour)) {
                    $basePriceKey2 = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                    $basePrice2 = $setting->getValue($basePriceKey2);
                    if (empty($basePrice2)) {
                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                        $basePrice2 = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                    }
                    $shiftMultiplier2 = 1.0;
                    if ($timeShiftType === 'afternoon') $shiftMultiplier2 = 1.5;
                    elseif ($timeShiftType === 'night') $shiftMultiplier2 = 2.0;
                    $timePricePerHour = $basePrice2 * $shiftMultiplier2;
                }
                if ($bookingCurrency === 'riel') {
                    $timePricePerHour *= ($setting->getValue('exchange_rate') ?? 4000);
                }
                $timeBlocks = round(($addedMinutes / 60.0) * 2) / 2;
                $addedPriceDelta = $timePricePerHour * $timeBlocks;
                $newAddedPrice = floatval($table['added_price'] ?? 0) + $addedPriceDelta;
                $discount = floatval($table['discount'] ?? 0);
                $newTotalPrice = $originalPrice + $newAddedPrice - $discount;
                if ($newTotalPrice < 0) $newTotalPrice = 0;
                $db = Database::getInstance()->getConnection();
                $stmt3 = $db->prepare("UPDATE game_tables SET original_price = ?, added_price = ?, total_price = ? WHERE id = ?");
                $stmt3->bind_param('dddi', $originalPrice, $newAddedPrice, $newTotalPrice, $tableId);
                $stmt3->execute();
                $stmt3->close();
            }
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'delete_table_time') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->deleteTableTime($id);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'duplicate_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->duplicate($id);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'delete_table_sale') {
        $controller = new ScheduleController();
        $controller->deleteTableSale();
    } elseif ($action == 'update_table_order') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $orderJson = $_POST['order'] ?? '[]';
        $order = json_decode($orderJson, true);
        $dayType = $_POST['day_type'] ?? 'normal';
        if (!empty($order) && is_array($order)) {
            $tableModel->updateOrder($order, $dayType);
        }
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action == 'start_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->start($id);
            // respond JSON for AJAX
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'started_at' => date('c')]);
                exit;
            }
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'start_booked_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->startBooked($id);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'started_at' => date('c')]);
                exit;
            }
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'stop_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $table = $tableModel->getById($id);
            $totalPrice = $tableModel->stop($id);

            // Telegram Notification for Table Payment
            if ($totalPrice !== false) {
                require_once __DIR__ . '/../app/models/Setting.php';
                $setting = new Setting();
                $bookingCurr = $setting->getValue('table_booking_currency') ?? 'usd';
                
                $variables = [
                    'table_name' => $table['name'] ?? 'Unknown',
                    'total_price' => number_format($totalPrice, 2),
                    'currency' => strtoupper($bookingCurr)
                ];
                $default = "💰 <b>ការទូទាត់ថ្លៃតារាង</b>\n🏟️ តារាង: {table_name}\n💵 ចំនួនទឹកប្រាក់: {total_price} {currency}";
                TelegramHelper::sendTemplated('payment', $variables, $default);
            }

            // respond JSON for AJAX
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'total_price' => $totalPrice]);
                exit;
            }
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'checkout') {
        try {
            // Accept JSON body from AJAX checkout
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            $transactionModel = new Transaction();
            $productModel = new Product();
            $ok = true;
            $seller_name = $_SESSION['pos_shift']['cashier_name'] ?? '';
            $tableId = intval($data['table_id'] ?? 0);
            $receiptNumber = intval($data['receipt_number'] ?? 0);
            // Ensure shift is open
            require_once __DIR__ . '/../app/models/Shift.php';
            $shiftModel = new Shift();
            $openShift = $shiftModel->getOpenShift();
            if (empty($data['items']) || !is_array($data['items']) || !$openShift) {
                $ok = false;
            }

            // Validate table and receipt
            if ($ok) {
                if ($tableId <= 0 || $receiptNumber <= 0 || $receiptNumber > 3) {
                    $ok = false;
                } else {
                    require_once __DIR__ . '/../app/models/GameTable.php';
                    $tableModel = new GameTable();
                    $table = $tableModel->getById($tableId);
                    if (!$table) { $ok = false; }
                }
            }

            if ($ok) {
                // Check stock for all items first
                foreach ($data['items'] as $it) {
                    $pid = intval($it['id'] ?? 0);
                    $qty = intval($it['qty'] ?? 0);
                    if ($pid > 0 && $qty > 0) {
                        $product = $productModel->getById($pid);
                        if (!$product || $product['stock'] < $qty) {
                            $ok = false;
                            break;
                        }
                    }
                }
            }

            if ($ok) {
                $shiftId = $openShift['id'];
                foreach ($data['items'] as $it) {
                    $pid = intval($it['id'] ?? 0);
                    $qty = intval($it['qty'] ?? 0);
                    $price = floatval($it['price'] ?? 0);
                    if ($pid > 0 && $qty > 0) {
                        $res = $transactionModel->sell($pid, $qty, $price, $seller_name, $shiftId, $tableId, $receiptNumber);
                        if ($res !== true) { $ok = false; break; }
                    }
                }

                if ($ok) {
                    // Telegram Notification for POS Sale
                    $totalPosPrice = 0;
                    $itemsText = "";
                    foreach ($data['items'] as $it) {
                        $totalPosPrice += ($it['price'] ?? 0) * ($it['qty'] ?? 0);
                        $itemsText .= "• " . ($it['name'] ?? 'Unknown product') . " x" . ($it['qty'] ?? 0) . "\n";
                    }

                    $variables = [
                        'receipt_number' => $receiptNumber ?? 'N/A',
                        'table_name' => ($table['name'] ?? 'None'),
                        'items' => $itemsText,
                        'total_price' => number_format($totalPosPrice, 2),
                        'seller_name' => ($seller_name ?: 'Unknown')
                    ];
                    $default = "🛒 <b>ការលក់ថ្មី (POS)</b>\n🧾 វិក្កយបត្រ: #{receipt_number}\n🏟️ តារាង: {table_name}\n📋 ទំនិញ:\n{items}\n💰 សរុប: {total_price} USD\n👤 អ្នកលក់: {seller_name}";
                    TelegramHelper::sendTemplated('sale', $variables, $default);
                }
            }

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => $ok]);
                exit;
            }
            header('Location: ?action=pos');
            exit;
        } catch (Exception $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            header('Location: ?action=pos');
            exit;
        }
    } elseif ($action == 'return_transaction') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        $transactionModel = new Transaction();
        $result = $transactionModel->returnItem($data['id'], $data['product_id'], $data['quantity']);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    } elseif ($action == 'open_shift') {
        $controller = new POSController();
        $controller->openShift();
    } elseif ($action == 'close_shift') {
        $controller = new POSController();
        $controller->closeShift();
    } elseif ($action == 'update_stock') {
        $productModel = new Product();
        $id = intval($_POST['id']);
        $stock = intval($_POST['stock']);
        $currentProduct = $productModel->getById($id);
        if ($currentProduct) {
            // reuse existing product fields and update only the stock
            $productModel->update(
                $id,
                $currentProduct['name'],
                $stock,
                $currentProduct['image'],
                $currentProduct['image_data'],
                $currentProduct['mime_type'],
                $currentProduct['price'],
                $currentProduct['discount'],
                $currentProduct['is_active']
            );
            
            // Telegram Notification for Stock Update
            $variables = [
                'product_name' => $currentProduct['name'],
                'old_stock' => $currentProduct['stock'],
                'new_stock' => $stock
            ];
            $default = "📦 <b>បច្ចុប្បន្នភាពស្តុក</b>\n🛍️ ផលិតផល: {product_name}\n🔢 ស្តុកចាស់: {old_stock}\n🔢 ស្តុកថ្មី: {new_stock}";
            TelegramHelper::sendTemplated('stock', $variables, $default);
        }
        header('Location: ?action=dashboard');
        exit;
    } elseif ($action == 'sell') {
        $transactionModel = new Transaction();
        $transactionModel->sell($_POST['product_id'], $_POST['quantity'], $_POST['price']);
        header('Location: ?action=dashboard');
        exit;
    }
    elseif ($action == 'add_product') {
        $productModel = new Product();
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $stock = intval($_POST['stock']);
        $currency = $_POST['currency'] ?? 'usd';
        $inputPrice = floatval($_POST['price'] ?? 0);
        $price = ($currency === 'riel') ? $inputPrice / $exchangeRate : $inputPrice; // Convert Riel to USD
        $discount = floatval($_POST['discount'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $category_id = intval($_POST['category_id'] ?? 0) ?: null;
        
        $image = '';
        $imageData = null;
        $mimeType = null;
        if (($_POST['image_type'] ?? '') == 'upload' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] == UPLOAD_ERR_OK) {
            $imageData = file_get_contents($_FILES['image_file']['tmp_name']);
            $mimeType = $_FILES['image_file']['type'];
        } elseif (($_POST['image_type'] ?? '') == 'url' && !empty($_POST['image_url'])) {
            $image = trim($_POST['image_url']);
        }
        
        if ($name !== '') {
            $productModel->create($name, $stock, $image, $imageData, $mimeType, $price, $discount, $is_active, $category_id);
            
            // Telegram Notification for New Product
            $variables = [
                'product_name' => $name,
                'old_stock' => 0,
                'new_stock' => $stock
            ];
            $default = "📦 <b>បច្ចុប្បន្នភាពស្តុក</b>\n🛍️ ផលិតផល: {product_name}\n🔢 ស្តុកចាស់: {old_stock}\n🔢 ស្តុកថ្មី: {new_stock}";
            TelegramHelper::sendTemplated('stock', $variables, $default);
        }
        header('Location: ?action=inventory');
        exit;
    }
    elseif ($action == 'edit_product') {
        if (!isset($_POST['id'])) {
            header('Location: ?action=inventory&error=1');
            exit;
        }
        $productModel = new Product();
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $currentStock = intval($_POST['current_stock']);
        $addStock = intval($_POST['add_stock']);
        $stock = $currentStock + $addStock; // Update stock by adding new stock
        $currency = $_POST['currency'] ?? 'usd';
        $inputPrice = floatval($_POST['price'] ?? 0);
        $price = ($currency === 'riel') ? $inputPrice / $exchangeRate : $inputPrice; // Convert Riel to USD
        $discount = floatval($_POST['discount'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $category_id = intval($_POST['category_id'] ?? 0) ?: null;
        
        $image = '';
        $imageData = null;
        $mimeType = null;
        $currentProduct = $productModel->getById($id);
        if (($_POST['image_type'] ?? '') == 'upload' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] == UPLOAD_ERR_OK) {
            $imageData = file_get_contents($_FILES['image_file']['tmp_name']);
            $mimeType = $_FILES['image_file']['type'];
            $image = ''; // Clear URL if uploading
        } elseif (($_POST['image_type'] ?? '') == 'url' && !empty($_POST['image_url'])) {
            $image = trim($_POST['image_url']);
            $imageData = null;
            $mimeType = null;
        } else {
            // Keep current
            $image = $currentProduct['image'];
            $imageData = $currentProduct['image_data'];
            $mimeType = $currentProduct['mime_type'];
        }
        
        if ($name !== '' && $productModel->update($id, $name, $stock, $image, $imageData, $mimeType, $price, $discount, $is_active, $category_id)) {
            // Log stock-in if add_stock > 0
            if ($addStock > 0) {
                if (file_exists(__DIR__ . '/../app/models/StockMovement.php')) {
                    require_once __DIR__ . '/../app/models/StockMovement.php';
                    $sm = new StockMovement();
                    $user = $_SESSION['user']['username'] ?? null;
                    $sm->create($id, 'in', $addStock, 'Stock added via product edit', $user);
                }
                
                // Telegram Notification for Stock In
                $variables = [
                    'product_name' => $name,
                    'old_stock' => $currentStock,
                    'new_stock' => $stock,
                    'add_stock' => $addStock
                ];
                $default = "📦 <b>បច្ចុប្បន្នភាពស្តុក</b>\n🛍️ ផលិតផល: {product_name}\n🔢 ស្តុកចាស់: {old_stock}\n🔢 ស្តុកថ្មី: {new_stock}";
                TelegramHelper::sendTemplated('stock', $variables, $default);
            }
            header('Location: ?action=inventory&updated=1');
        } else {
            header('Location: ?action=inventory&error=1');
        }
        exit;
    } elseif ($action == 'delete_product') {
        $productModel = new Product();
        $id = intval($_POST['id']);
        if ($id > 0) {
            $productModel->delete($id);
        }
        header('Location: ?action=inventory');
        exit;
    } elseif ($action == 'create_user') {
        $controller = new UserController();
        $controller->create();
    } elseif ($action == 'edit_user') {
        $controller = new UserController();
        $controller->edit();
    } elseif ($action == 'toggle_user') {
        $controller = new UserController();
        $controller->toggle();
    } elseif ($action == 'delete_user') {
        $controller = new UserController();
        $controller->delete();
    } elseif ($action == 'add_category') {
        $controller = new InventoryController();
        $controller->addCategory();
    } elseif ($action == 'edit_category') {
        $controller = new InventoryController();
        $controller->editCategory();
    } elseif ($action == 'delete_category') {
        $controller = new InventoryController();
        $controller->deleteCategory();
    } elseif ($action == 'settings') {
        $controller = new SettingsController();
        $controller->index();
    } elseif ($action == 'process_booking') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $table_id = intval($_POST['table_id']);
        $booked_by = trim($_POST['booked_by']);
        $phone = trim($_POST['phone']);
        $booking_date = trim($_POST['booking_date']);
        $start_time = trim($_POST['start_time']);
        $duration_hours = floatval($_POST['duration_hours']);
        $processed_by = $_SESSION['user']['username'] ?? null;
        if ($table_id > 0 && !empty($booked_by) && !empty($phone) && !empty($booking_date) && !empty($start_time) && $duration_hours > 0) {
            if ($tableModel->book($table_id, $booked_by, $phone, $processed_by, $booking_date, $start_time, $duration_hours)) {
                $bookedTable = $tableModel->getById($table_id);
                $bookingSetting = new Setting();
                $bookingCurrency = strtoupper($bookingSetting->getValue('table_booking_currency') ?? 'usd');
                $bookingVariables = [
                    'table_name' => $bookedTable['name'] ?? 'Unknown',
                    'customer_name' => $booked_by,
                    'phone' => $phone,
                    'booking_date' => $booking_date,
                    'start_time' => $start_time,
                    'duration' => $duration_hours,
                    'total_price' => number_format(floatval($bookedTable['total_price'] ?? 0), 2),
                    'currency' => $bookingCurrency
                ];
                $bookingDefault = "📦 <b>ការកក់តារាងថ្មី</b>\n🏟️ តារាង: {table_name}\n👤 អតិថិជន: {customer_name}\n📞 ទូរស័ព្ទ: {phone}\n📅 ថ្ងៃកក់: {booking_date}\n⏰ ម៉ោងលេង: {start_time}\n⏱️ រយៈពេល: {duration} ម៉ោង\n💰 តម្លៃសរុប: {total_price} {currency}";
                TelegramHelper::sendTemplated('booking', $bookingVariables, $bookingDefault);
            }
        }
        header('Location: ?action=book_table&success=1');
        exit;
    } elseif ($action == 'send_shift_receipt_telegram') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if ($data) {
            $variables = [
                'date' => $data['date'] ?? '',
                'pos_sales' => $data['pos_sales'] ?? '0.00',
                'table_sales' => $data['table_sales'] ?? '0.00',
                'grand_total' => $data['grand_total'] ?? '0.00',
                'cash_count' => $data['cash_count'] ?? '0.00',
                'short_over' => $data['short_over'] ?? '0.00',
                'cashier' => $data['cashier'] ?? 'Unknown'
            ];
            $default = "🏁 <b>របាយការណ៍បិទវេន</b>\n📅 ថ្ងៃ: {date}\n🛒 លក់ POS: {pos_sales} USD\n🏟️ លក់តារាង: {table_sales} USD\n💰 សរុប: {grand_total} USD\n---\n💵 លុយរាប់បាន: {cash_count}\n📉 លើស/ខ្វះ: {short_over}\n👤 អ្នកបិទ: {cashier}";
            require_once __DIR__ . '/../app/helpers/TelegramHelper.php';
            $success = TelegramHelper::sendTemplated('receipt', $variables, $default);
            header('Content-Type: application/json');
            echo json_encode(['success' => $success]);
        }
        exit;
    } elseif ($action == 'cancel_booking') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->cancelBooking($id);
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'stop_table') {
        require_once __DIR__ . '/../app/models/GameTable.php';
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $tableModel->stop($id);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
        }
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'update_qr_order') {
        $controller = new SettingsController();
        $controller->update_qr_order();
    } elseif ($action == 'update_qr') {
        $controller = new SettingsController();
        $controller->update_qr();
    } elseif ($action == 'delete_qr') {
        $controller = new SettingsController();
        $controller->delete_qr();
    } elseif ($action == 'replace_qr') {
        $controller = new SettingsController();
        $controller->replace_qr();
    } elseif ($action == 'update_poster_order') {
        $controller = new SettingsController();
        $controller->update_poster_order();
    } elseif ($action == 'update_poster') {
        $controller = new SettingsController();
        $controller->update_poster();
    } elseif ($action == 'delete_poster') {
        $controller = new SettingsController();
        $controller->delete_poster();
    } elseif ($action == 'replace_poster') {
        $controller = new SettingsController();
        $controller->replace_poster();
    } elseif ($action == 'update_table_image_order') {
        $controller = new SettingsController();
        $controller->update_table_image_order();
    } elseif ($action == 'update_table_image') {
        $controller = new SettingsController();
        $controller->update_table_image();
    } elseif ($action == 'open_schedule_session') {
        try {
            $sport_type = trim($_POST['sport_type'] ?? 'football');
            $shift_id = intval($_POST['shift_id'] ?? 0);
            $opener = trim($_POST['opener'] ?? '');
            $day_type = trim($_POST['day_type'] ?? 'normal');
            if (empty($opener) || $shift_id <= 0) {
                header('Location: ?action=schedule&error=2');
                exit;
            }
            require_once __DIR__ . '/../app/models/SportsShift.php';
            $shiftModel = new SportsShift();
            $shift = $shiftModel->getById($shift_id);
            if (!$shift) {
                header('Location: ?action=schedule&error=2');
                exit;
            }
            // Reset daily sales logic removed - we want to preserve historical data across shifts
            $db = Database::getInstance()->getConnection();
            $sessionData = [
                'sport_type' => $sport_type,
                'shift_id' => $shift_id,
                'shift_name' => $shift['name'],
                'shift_start' => $shift['start_time'],
                'shift_end' => $shift['end_time'],
                'opener' => $opener,
                'day_type' => $day_type,
                'opened_at' => date('Y-m-d H:i:s')
            ];
            $_SESSION['schedule_session'] = $sessionData;
            // Store in database for persistence across browsers
            require_once __DIR__ . '/../app/models/Setting.php';
            $setting = new Setting();
            $setting->setValue('active_schedule_session', json_encode($sessionData));

            // Also auto-open a POS shift if none is open yet
            require_once __DIR__ . '/../app/models/Shift.php';
            $posShiftModel = new Shift();
            $openPos = $posShiftModel->getOpenShift();
            if (!$openPos) {
                // Use current user as cashier, starting cash = 0, currency = riel by default
                $cashierId = intval($_SESSION['user']['id'] ?? 0);
                $cashierName = trim($_SESSION['user']['username'] ?? '');
                if ($cashierId > 0 && $cashierName !== '') {
                    $newShiftId = $posShiftModel->open($cashierId, $cashierName, 0.0, 'riel');
                    if ($newShiftId) {
                        $_SESSION['pos_shift'] = [
                            'id' => $newShiftId,
                            'cashier_id' => $cashierId,
                            'cashier_name' => $cashierName,
                            'starting_cash' => 0.0,
                            'starting_currency' => 'riel',
                            'opened_at' => date('Y-m-d H:i:s'),
                            'opened_at_timestamp' => time()
                        ];
                    }
                }
            }
            header('Location: ?action=schedule');
            exit;
        } catch (Exception $e) {
            error_log('Error in open_schedule_session: ' . $e->getMessage());
            header('Location: ?action=schedule&error=500');
            exit;
        }
    } elseif ($action == 'close_schedule_session') {
        $shiftId = $_SESSION['schedule_session']['shift_id'] ?? null;
        $opener = $_SESSION['schedule_session']['opener'] ?? '';
        $closer = $_SESSION['user']['username'] ?? '';
        if ($shiftId) {
            require_once __DIR__ . '/../app/models/GameTable.php';
            $tableModel = new GameTable();
            // First, stop all running tables to record sales
            $tables = $tableModel->getAllRunning();
            foreach ($tables as $table) {
                $tableModel->stop($table['id'], $opener);
            }
            // Then archive all tables
            $tableModel->archiveAllTables();
        }
        // Mark session as closed instead of unsetting
        $_SESSION['schedule_session']['closed_at'] = date('Y-m-d H:i:s');
        $_SESSION['schedule_session']['closed_by'] = $closer;
        // Update in database
        require_once __DIR__ . '/../app/models/Setting.php';
        $setting = new Setting();
        $setting->setValue('active_schedule_session', json_encode($_SESSION['schedule_session']));

        // Also close any open POS shift and compute totals
        require_once __DIR__ . '/../app/models/Shift.php';
        $posShiftModel = new Shift();
        $openPosShift = $posShiftModel->getOpenShift();
        $closedPosTotal = 0.0;
        $closedTableTotal = 0.0;
        $closedNetCash = 0.0;
        if ($openPosShift) {
            try {
                $posShiftId = intval($openPosShift['id']);
                $openedAt = $openPosShift['opened_at'];
                $cashierName = $openPosShift['cashier_name'];

                // Close the shift (set closed_at and closed_by)
                $posShiftModel->close($posShiftId, $closer);

                // Calculate totals for POS shift
                $db = Database::getInstance()->getConnection();
                // POS product sales
                $stmt = $db->prepare("SELECT SUM(price * quantity) as total_sales FROM transactions WHERE shift_id = ? OR (shift_id IS NULL AND date >= ? AND seller_name = ?)");
                $stmt->bind_param("iss", $posShiftId, $openedAt, $cashierName);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $totalSales = (float)($row['total_sales'] ?? 0);
                $stmt->close();

                // Table sales handled by same cashier during shift
                $stmt2 = $db->prepare("SELECT SUM(total_price) as total FROM table_sales WHERE processed_by = ? AND stop_time >= ?");
                $stmt2->bind_param("ss", $cashierName, $openedAt);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                $row2 = $result2->fetch_assoc();
                $tableSales = (float)($row2['total'] ?? 0);
                $stmt2->close();
                $totalSales += $tableSales;
                $closedPosTotal = $totalSales - $tableSales;
                $closedTableTotal = $tableSales;

                $totalSpent = 0.0; // No expenses tracking yet
                $startingCash = (float)$openPosShift['starting_cash'];
                $netCash = $startingCash + $totalSales - $totalSpent;
                $closedNetCash = $netCash;

                $openedTs = strtotime($openedAt);
                if ($openedTs <= 0) { $openedTs = time(); }
                $duration_seconds = time() - $openedTs;

                // Persist summary to shifts table
                $stmt3 = $db->prepare("UPDATE shifts SET total_sales = ?, total_spent = ?, net_cash = ?, duration_seconds = ? WHERE id = ?");
                $stmt3->bind_param("dddii", $totalSales, $totalSpent, $netCash, $duration_seconds, $posShiftId);
                $stmt3->execute();
                $stmt3->close();

                // Clear POS session if set
                if (isset($_SESSION['pos_shift'])) {
                    unset($_SESSION['pos_shift']);
                }
                // Store last closing cash for UI consistency
                $_SESSION['last_closing_cash'] = $netCash;
            } catch (Exception $e) {
                // Swallow errors to not block schedule closing, but log if needed
                // You may add logging here if desired
            }
        }
        // Notify Telegram once with the complete sports-session close summary.
        $closeCurrency = strtoupper((new Setting())->getValue('table_booking_currency') ?? 'usd');
        $closeVariables = [
            'date' => date('Y-m-d'),
            'pos_sales' => number_format($closedPosTotal, 2),
            'table_sales' => number_format($closedTableTotal, 2),
            'grand_total' => number_format($closedPosTotal + $closedTableTotal, 2),
            'cash_count' => number_format($closedNetCash, 2),
            'short_over' => '0.00',
            'cashier' => $closer ?: 'Unknown',
            'currency' => $closeCurrency
        ];
        $closeDefault = "🏁 <b>របាយការណ៍បិទវគ្គ</b>\n📅 ថ្ងៃ: {date}\n🛒 លក់ POS: {pos_sales} {currency}\n🏟️ លក់តារាង: {table_sales} {currency}\n💰 សរុប: {grand_total} {currency}\n💵 សាច់ប្រាក់សរុប: {cash_count} {currency}\n👤 អ្នកបិទ: {cashier}";
        TelegramHelper::sendTemplated('receipt', $closeVariables, $closeDefault);
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'save_shift') {
        require_once __DIR__ . '/../app/models/SportsShift.php';
        $shiftModel = new SportsShift();
        $id = intval($_POST['shift_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $price = floatval($_POST['price_per_hour'] ?? 0);
        if ($name && $startTime && $endTime) {
            if ($id > 0) {
                $shiftModel->update($id, $name, $startTime, $endTime);
            } else {
                $id = $shiftModel->add($name, $startTime, $endTime);
            }
            // Save price
            require_once __DIR__ . '/../app/models/Setting.php';
            $setting = new Setting();
            $setting->setValue('shift_price_' . $id, $price);
        }
        header('Location: ?action=settings&tab=shifts');
        exit;
    } elseif ($action == 'toggle_shift') {
        require_once __DIR__ . '/../app/models/SportsShift.php';
        $shiftModel = new SportsShift();
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $shiftModel->toggleActive($id);
        }
        header('Location: ?action=settings&tab=shifts');
        exit;
    } elseif ($action == 'delete_shift') {
        require_once __DIR__ . '/../app/models/SportsShift.php';
        $shiftModel = new SportsShift();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $shiftModel->delete($id);
        }
        header('Location: ?action=settings&tab=shifts');
        exit;
    } elseif ($action == 'settings') {
        require_once __DIR__ . '/../app/models/Setting.php';
        $settingModel = new Setting();
        $tab = $_POST['tab'] ?? 'general';
        $errors = [];

        if ($tab == 'general') {
            $site_name = trim($_POST['site_name'] ?? '');
            $admin_email = trim($_POST['admin_email'] ?? '');
            $language = trim($_POST['language'] ?? 'km');

            $_SESSION['site_name'] = $site_name;
            $_SESSION['admin_email'] = $admin_email;
            $_SESSION['language'] = $language;

            $settingModel->setValue('site_name', $site_name);
            $settingModel->setValue('admin_email', $admin_email);
            $settingModel->setValue('language', $language);

            // Handle logo upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] == UPLOAD_ERR_OK) {
                $logoData = file_get_contents($_FILES['logo']['tmp_name']);
                $mime = $_FILES['logo']['type'];
                $filename = $_FILES['logo']['name'];
                $settingModel->saveLogo($filename, $mime, $logoData);
            }

            // Handle poster upload
            if (isset($_FILES['poster']) && $_FILES['poster']['error'] == UPLOAD_ERR_OK) {
                $posterData = file_get_contents($_FILES['poster']['tmp_name']);
                $mime = $_FILES['poster']['type'];
                $filename = $_FILES['poster']['name'];
                $name = trim($_POST['poster_name'] ?? '');
                $settingModel->savePoster($filename, $mime, $posterData, $name);
            }
        } elseif ($tab == 'currency') {
            $exchange_rate = floatval($_POST['exchange_rate'] ?? 4000);
            $_SESSION['exchange_rate'] = $exchange_rate;
            $settingModel->setValue('exchange_rate', $exchange_rate);
        } elseif ($tab == 'booking') {
            $booking_currency = trim($_POST['booking_currency'] ?? 'usd');
            $exchange_rate = $exchange_rate ?? 4000;

            $normal_price = floatval($_POST['table_booking_price_normal_per_hour'] ?? 5.00);
            $weekend_price = floatval($_POST['table_booking_price_weekend_per_hour'] ?? 6.00);
            $holiday_price = floatval($_POST['table_booking_price_holiday_per_hour'] ?? 8.00);

            if ($booking_currency === 'riel') {
                $normal_price /= $exchange_rate;
                $weekend_price /= $exchange_rate;
                $holiday_price /= $exchange_rate;
            }

            $settingModel->setValue('table_booking_currency', $booking_currency);
            $settingModel->setValue('table_booking_price_normal_per_hour', $normal_price);
            $settingModel->setValue('table_booking_price_weekend_per_hour', $weekend_price);
            $settingModel->setValue('table_booking_price_holiday_per_hour', $holiday_price);

            // Save table configs
            $default_table_image = trim($_POST['default_table_image'] ?? '');
            $settingModel->setValue('default_table_image', $default_table_image);
            
            // Clear old image values (no longer used)
            for ($i = 1; $i <= 20; $i++) {
                $settingModel->setValue('table_image_' . $i, '');
            }
            
            // Save table names
            for ($i = 1; $i <= 20; $i++) {
                $name = trim($_POST['table_name_' . $i] ?? '');
                $settingModel->setValue('table_name_' . $i, $name);
            }

            $_SESSION['booking_save_status'] = ['saved' => true];
        } elseif ($tab == 'payment') {
            // Handle QR upload
            if (isset($_FILES['payment_qr']) && $_FILES['payment_qr']['error'] == UPLOAD_ERR_OK) {
                $qrData = file_get_contents($_FILES['payment_qr']['tmp_name']);
                $mime = $_FILES['payment_qr']['type'];
                $filename = $_FILES['payment_qr']['name'];
                $name = trim($_POST['qr_name'] ?? '');
                $settingModel->saveQR($filename, $mime, $qrData, $name);
            }
        }

        header('Location: ?action=settings&tab=' . $tab . '&saved=1');
        exit;
    }
} else {
    switch ($action) {
        case 'login':
            include __DIR__ . '/../app/views/login.php';
            break;
        case 'dashboard':
            $controller = new DashboardController();
            $controller->index();
            break;
        case 'schedule':
            $controller = new ScheduleController();
            $controller->index();
            break;
        case 'table_list':
            $controller = new ScheduleController();
            $controller->tableList();
            break;
        case 'inventory':
            $controller = new InventoryController();
            $controller->index();
            break;
        case 'add_product':
            $controller = new InventoryController();
            $controller->add();
            break;
        case 'edit_product':
            if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                $controller = new InventoryController();
                $controller->edit();
            }
            break;
        case 'categories':
            $controller = new InventoryController();
            $controller->categories();
            break;
        case 'add_category':
            $controller = new InventoryController();
            $controller->addCategory();
            break;
        case 'edit_category':
            if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                $controller = new InventoryController();
                $controller->editCategory();
            }
            break;
        case 'edit_event':
            if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                $controller = new ScheduleController();
                $controller->edit();
            }
            break;
        case 'edit_table':
            if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                $id = $_GET['id'] ?? null;
                if (!$id) {
                    header('Location: ?action=schedule');
                    exit;
                }
                require_once __DIR__ . '/../app/models/GameTable.php';
                $tableModel = new GameTable();
                $table = $tableModel->getById(intval($id));
                if (!$table) {
                    header('Location: ?action=schedule');
                    exit;
                }
                require_once __DIR__ . '/../app/models/SportsShift.php';
                $shiftModel = new SportsShift();
                $shifts = $shiftModel->getActive();
                include __DIR__ . '/../app/views/schedule/edit_table.php';
            }
            break;
        case 'pos':
            $controller = new POSController();
            $controller->index();
            break;
        case 'open_shift':
            $controller = new POSController();
            $controller->openShift();
            break;
        case 'close_shift':
            $controller = new POSController();
            $controller->closeShift();
            break;
        case 'get_shift_summary':
            $controller = new POSController();
            $controller->getShiftSummary();
            break;
        case 'settings':
            $controller = new SettingsController();
            $controller->index();
            break;
        case 'report':
            $controller = new ReportController();
            $controller->index();
            break;
        case 'users':
            $controller = new UserController();
            $controller->index();
            break;
        case 'create_user':
            $controller = new UserController();
            $controller->create();
            break;
        case 'edit_user':
            if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                $controller = new UserController();
                $controller->edit();
            }
            break;
        case 'sale_report':
            $controller = new SaleController();
            $controller->saleReport();
            break;
        case 'sales_report_full':
            $controller = new SaleController();
            $controller->combinedReport();
            break;
        case 'sales_transaction':
            $controller = new SaleController();
            $controller->salesTransaction();
            break;
        case 'invoice':
            $controller = new SaleController();
            $controller->invoice();
            break;
        case 'invoice_detail':
            $controller = new SaleController();
            $controller->invoiceDetail();
            break;
        case 'book_table':
            $controller = new MobileController();
            $controller->bookTable();
            break;
        case 'shift_report':
            $controller = new ScheduleController();
            $controller->shiftReport();
            break;
        case 'shift_close':
            $controller = new ScheduleController();
            $controller->shiftClose();
            break;
        case 'shift_close_receipt':
            $controller = new ScheduleController();
            $controller->shiftCloseReceipt();
            break;
        case 'export_stock_io_excel':
            require_once __DIR__ . '/../app/models/Transaction.php';
            require_once __DIR__ . '/../app/models/StockMovement.php';
            $transactionModel = new Transaction();
            $smModel = new StockMovement();
            $stockIoStartDate = $_GET['stock_io_start_date'] ?? '';
            $stockIoEndDate = $_GET['stock_io_end_date'] ?? '';
            if ($stockIoStartDate && $stockIoEndDate) {
                $transactions = $transactionModel->getByDateRange($stockIoStartDate, $stockIoEndDate);
                $stockIns = $smModel->getByDateRange($stockIoStartDate, $stockIoEndDate, 'in');
            } else {
                $transactions = $transactionModel->getRecent(168);
                $stockIns = $smModel->getRecent(168, 'in');
            }
            // Filter transactions to only POS sales
            $transactions = array_filter($transactions, function($t) {
                return !empty($t['shift_id']);
            });
            // Output XLSX using PhpSpreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(10);
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(30);
            $sheet->getColumnDimension('D')->setWidth(10);
            $sheet->getColumnDimension('E')->setWidth(15);
            $sheet->getColumnDimension('F')->setWidth(15);
            $sheet->getColumnDimension('G')->setWidth(20);
            // Stock Out
            $sheet->setCellValue('A1', 'Stock Out (Sales)');
            $sheet->mergeCells('A1:G1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('4F81BD');
            $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A2', 'ID');
            $sheet->setCellValue('B2', 'Date');
            $sheet->setCellValue('C2', 'Product');
            $sheet->setCellValue('D2', 'Qty');
            $sheet->setCellValue('E2', 'Price');
            $sheet->setCellValue('F2', 'Total');
            $sheet->setCellValue('G2', 'Seller');
            $sheet->getStyle('A2:G2')->getFont()->setBold(true);
            $sheet->getStyle('A2:G2')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('DCE6F1');
            $sheet->getStyle('A2:G2')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $row = 3;
            foreach ($transactions as $t) {
                $sheet->setCellValue('A' . $row, $t['id']);
                $sheet->setCellValue('B' . $row, date('d/m/Y h:i:s A', strtotime($t['date'])));
                $sheet->setCellValue('C' . $row, $t['product_name'] ?? 'Unknown');
                $sheet->setCellValue('D' . $row, intval($t['quantity']));
                $sheet->setCellValue('E' . $row, '$' . number_format(floatval($t['price']), 2));
                $sheet->setCellValue('F' . $row, '$' . number_format(floatval($t['price']) * intval($t['quantity']), 2));
                $sheet->setCellValue('G' . $row, $t['seller_name'] ?? 'N/A');
                $row++;
            }
            if ($row > 3) {
                $sheet->getStyle('A3:G' . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
            // Stock In
            $stockInTitleRow = $row + 1;
            $sheet->setCellValue('A' . $stockInTitleRow, 'Stock In (Notes)');
            $sheet->mergeCells('A' . $stockInTitleRow . ':E' . $stockInTitleRow);
            $sheet->getStyle('A' . $stockInTitleRow)->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A' . $stockInTitleRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('9BBB59');
            $sheet->getStyle('A' . $stockInTitleRow)->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A' . $stockInTitleRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $stockInHeaderRow = $row + 2;
            $sheet->setCellValue('A' . $stockInHeaderRow, 'Date');
            $sheet->setCellValue('B' . $stockInHeaderRow, 'Product');
            $sheet->setCellValue('C' . $stockInHeaderRow, 'Qty');
            $sheet->setCellValue('D' . $stockInHeaderRow, 'Source');
            $sheet->setCellValue('E' . $stockInHeaderRow, 'Note');
            $sheet->getStyle('A' . $stockInHeaderRow . ':E' . $stockInHeaderRow)->getFont()->setBold(true);
            $sheet->getStyle('A' . $stockInHeaderRow . ':E' . $stockInHeaderRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2D6');
            $sheet->getStyle('A' . $stockInHeaderRow . ':E' . $stockInHeaderRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $row += 3;
            $startDataRow = $row;
            foreach ($stockIns as $si) {
                $sheet->setCellValue('A' . $row, date('d/m/Y h:i:s A', strtotime($si['created_at'])));
                $sheet->setCellValue('B' . $row, $si['product_name'] ?? 'Unknown');
                $sheet->setCellValue('C' . $row, intval($si['qty']));
                $sheet->setCellValue('D' . $row, $si['source_user'] ?? '');
                $sheet->setCellValue('E' . $row, $si['note'] ?? '');
                $row++;
            }
            if ($row > $startDataRow) {
                $sheet->getStyle('A' . $startDataRow . ':E' . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
            $writer = new Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="stock_io_report.xlsx"');
            $writer->save('php://output');
            exit;
            break;
        case 'print_table_receipt':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                header('Location: ?action=schedule');
                exit;
            }
            require_once __DIR__ . '/../app/models/GameTable.php';
            $tableModel = new GameTable();
            $table = $tableModel->getById(intval($id));
            if (!$table) {
                header('Location: ?action=schedule');
                exit;
            }
            $sales = $tableModel->getSalesForTable($id);
            
            // Get POS transactions for this table
            require_once __DIR__ . '/../app/models/Transaction.php';
            $transactionModel = new Transaction();
            $posTransactions = $transactionModel->getByTableId($id);
            
            // If table is running, add current session as a sale
            if ($table['is_running'] && $table['start_time']) {
                require_once __DIR__ . '/../app/models/Setting.php';
                $setting = new Setting();
                $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                
                // Determine shift type
                $startHour = date('H', strtotime($table['start_time']));
                if ($startHour >= 6 && $startHour < 16) {
                    $shiftType = 'morning';
                } elseif ($startHour >= 16 && $startHour < 18) {
                    $shiftType = 'afternoon';
                } else {
                    $shiftType = 'night';
                }
                
                // Get table type dynamically
                $tableType = 'small';
                $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                
                $smallList = array_map('intval', explode(',', $smallNumbers));
                $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                
                $tableNumber = $table['table_number'] ?? 0;
                $tableName = $table['name'] ?? '';
                
                // Extract number from name if not set
                if ($tableNumber == 0) {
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
                
                // Name-based override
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
                $dayTypeStr = ($table['day_type'] === 'holiday') ? 'weekend' : $table['day_type'];
                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shiftType;
                $pricePerHour = $setting->getValue($priceKey);
                if (empty($pricePerHour)) {
                    // Fallback
                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                    $basePrice = $setting->getValue($basePriceKey);
                    if (empty($basePrice)) {
                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                        $basePrice = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                    }
                    
                    $shiftMultiplier = 1.0;
                    if ($shiftType === 'afternoon') {
                        $shiftMultiplier = 1.5;
                    } elseif ($shiftType === 'night') {
                        $shiftMultiplier = 2.0;
                    }
                    $pricePerHour = $basePrice * $shiftMultiplier;
                }
                
                // Apply currency conversion
                if ($bookingCurrency === 'riel') {
                    $pricePerHour *= $exchangeRate;
                }
                
                $start = strtotime($table['start_time']);
                $now = time();
                $durationMinutes = round(($now - $start) / 60);
                $totalPrice = $pricePerHour * ($durationMinutes / 60);
                
                // Add additional times if any
                $tableTimes = $tableModel->getTableTimes($id);
                $additionalPrice = 0;
                foreach ($tableTimes as $time) {
                    $tstart = strtotime($time['start_time']);
                    $tend = strtotime($time['end_time']);
                    $durMin = 0;
                    if ($tend > $tstart) {
                        $durMin = round(($tend - $tstart) / 60);
                    }
                    // Determine price per hour for this added time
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
                $totalPrice += $additionalPrice;
                
                $currentSale = [
                    'table_name' => $table['name'],
                    'sport_type' => $table['sport_type'],
                    'day_type' => $table['day_type'],
                    'start_time' => $table['start_time'],
                    'duration_minutes' => $durationMinutes,
                    'price_per_hour' => $pricePerHour,
                    'total_price' => $totalPrice,
                    'discount' => $table['discount'] ?? 0
                ];
                array_unshift($sales, $currentSale); // Add to beginning
            }
            
            include __DIR__ . '/../app/views/schedule/table_receipt.php';
            break;
        case 'print_table_sale_receipt':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                header('Location: ?action=table_list');
                exit;
            }
            require_once __DIR__ . '/../app/models/TableSale.php';
            $tableSaleModel = new TableSale();
            $sale = $tableSaleModel->getById(intval($id));
            if (!$sale) {
                header('Location: ?action=table_list');
                exit;
            }
            // Get discount from the table if it exists
            require_once __DIR__ . '/../app/models/GameTable.php';
            $tableModel = new GameTable();
            $tableRecord = $tableModel->getById($sale['table_id']);
            $discount = $tableRecord['discount'] ?? 0;
            $sale['discount'] = $discount;
            // Create a table-like object for the receipt
            $table = [
                'id' => $sale['table_id'],
                'table_number' => $sale['table_id'],
                'name' => $sale['table_name'],
                'sport_type' => $sale['sport_type'],
                'day_type' => $sale['day_type'],
                'start_time' => $sale['start_time'],
                'minutes' => $sale['duration_minutes'],
                'total_price' => $sale['total_price'],
                'price_per_hour' => $sale['price_per_hour'],
                'shift_id' => $sale['shift_id'] ?? null,
                'created_at' => $sale['created_at'],
                'discount' => $discount
            ];
            // Set sales array for the receipt template
            $sales = [$sale];
            
            // Get POS transactions for this table
            require_once __DIR__ . '/../app/models/Transaction.php';
            $transactionModel = new Transaction();
            $posTransactions = $transactionModel->getByTableId($sale['table_id']);
            
            include __DIR__ . '/../app/views/schedule/table_receipt.php';
            break;
    }
}
?>
