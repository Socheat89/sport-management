<?php
session_start();
date_default_timezone_set('Asia/Phnom_Penh');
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
    $defaultPerms = $userModel->getDefaultPermissions('pos');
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
        $table_size = trim($_POST['table_size'] ?? 'small');
        if ($start_time && $end_time) {
            $start = strtotime($start_time);
            $end = strtotime($end_time);
            $minutes = round(($end - $start) / 60);
            $durationHours = $minutes / 60.0;
        } else {
            $minutes = 60; // default 1 hour
            $durationHours = 1.0;
        }
        $tableName = $setting->getValue('table_name_' . $table_number) ?: 'Table ' . $table_number;
        if ($id == 0 && $customerName !== '') {
            $newId = $tableModel->add($sport, $tableName, $minutes, $day_type, $table_number, $start_time, $shift_id, $durationHours, $table_size);
            if ($newId) {
                // Set booked details
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("UPDATE game_tables SET booked_by = ?, phone = ?, status = 'booked', booked_at = NOW() WHERE id = ?");
                $stmt->bind_param('ssi', $customerName, $phone, $newId);
                $stmt->execute();
                $stmt->close();
            }
        } elseif ($id > 0 && $customerName !== '') {
            $tableModel->update($id, $sport, $tableName, $minutes, $day_type, $start_time, $shift_id, $durationHours, $table_size);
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
        $tableModel = new GameTable();
        $id = intval($_POST['id'] ?? 0);
        $sport_type = trim($_POST['sport_type'] ?? 'football');
        $name = trim($_POST['name'] ?? '');
        $start_time = trim($_POST['start_time'] ?? '');
        $end_time = trim($_POST['end_time'] ?? '');
        $day_type = trim($_POST['day_type'] ?? 'normal');
        $shift_id = intval($_POST['shift_id'] ?? 0);
        if ($id > 0 && $name !== '' && $start_time !== '' && $end_time !== '') {
            $start = strtotime($start_time);
            $end = strtotime($end_time);
            $minutes = round(($end - $start) / 60);
            $durationHours = $minutes / 60.0;
            $tableModel->update($id, $sport_type, $name, $minutes, $day_type, $start_time, $shift_id, $durationHours);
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
            $totalPrice = $tableModel->stop($id);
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
        }
        header('Location: ?action=inventory');
        exit;
    }
    elseif ($action == 'edit_product') {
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
            $tableModel->book($table_id, $booked_by, $phone, $processed_by, $booking_date, $start_time, $duration_hours);
        }
        header('Location: ?action=book_table&success=1');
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
    } elseif ($action == 'open_schedule_session') {
        $sport_type = trim($_POST['sport_type'] ?? 'football');
        $shift_id = intval($_POST['shift_id'] ?? 0);
        $opener = trim($_POST['opener'] ?? '');
        $day_type = trim($_POST['day_type'] ?? 'normal');
        if (empty($opener) || $shift_id <= 0) {
            header('Location: ?action=schedule&error=1');
            exit;
        }
        require_once __DIR__ . '/../app/models/SportsShift.php';
        $shiftModel = new SportsShift();
        $shift = $shiftModel->getById($shift_id);
        if (!$shift) {
            header('Location: ?action=schedule&error=1');
            exit;
        }
        $_SESSION['schedule_session'] = [
            'sport_type' => $sport_type,
            'shift_id' => $shift_id,
            'shift_name' => $shift['name'],
            'shift_start' => $shift['start_time'],
            'shift_end' => $shift['end_time'],
            'opener' => $opener,
            'day_type' => $day_type,
            'opened_at' => date('Y-m-d H:i:s')
        ];
        header('Location: ?action=schedule');
        exit;
    } elseif ($action == 'close_schedule_session') {
        $shiftId = $_SESSION['schedule_session']['shift_id'] ?? null;
        if ($shiftId) {
            require_once __DIR__ . '/../app/models/GameTable.php';
            $tableModel = new GameTable();
            $tableModel->archiveTablesByShift($shiftId);
        }
        unset($_SESSION['schedule_session']);
        header('Location: ?action=shift_report&shift_id=' . $shiftId);
        exit;
    } elseif ($action == 'save_shift') {
        require_once __DIR__ . '/../app/models/SportsShift.php';
        $shiftModel = new SportsShift();
        $id = intval($_POST['shift_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $smallPrice = floatval($_POST['small_price'] ?? 0);
        $frontPrice = floatval($_POST['front_price'] ?? 0);
        $backPrice = floatval($_POST['back_price'] ?? 0);
        if ($name && $startTime && $endTime) {
            if ($id > 0) {
                $shiftModel->update($id, $name, $startTime, $endTime);
            } else {
                $id = $shiftModel->add($name, $startTime, $endTime);
            }
            // Save prices
            require_once __DIR__ . '/../app/models/Setting.php';
            $setting = new Setting();
            $setting->setValue('shift_price_' . $id . '_small', $smallPrice);
            $setting->setValue('shift_price_' . $id . '_front_middle', $frontPrice);
            $setting->setValue('shift_price_' . $id . '_large_back', $backPrice);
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
            $full_weight = trim($_POST['full_weight'] ?? '100');

            $_SESSION['site_name'] = $site_name;
            $_SESSION['admin_email'] = $admin_email;
            $_SESSION['language'] = $language;
            $_SESSION['full_weight'] = $full_weight;

            $settingModel->setValue('site_name', $site_name);
            $settingModel->setValue('admin_email', $admin_email);
            $settingModel->setValue('language', $language);
            $settingModel->setValue('full_weight', $full_weight);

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
        } elseif ($tab == 'table-prices') {
            $booking_currency = trim($_POST['table_booking_currency'] ?? 'usd');
            $exchange_rate = $exchange_rate ?? 4000;

            $settingModel->setValue('table_booking_currency', $booking_currency);

            // Save detailed table size prices
            $sizes = ['small', 'front_middle', 'large_back'];
            $dayTypes = ['normal', 'weekend', 'holiday'];
            foreach ($sizes as $size) {
                foreach ($dayTypes as $day) {
                    $key = 'table_size_' . $size . '_price_' . $day;
                    $price = floatval($_POST[$key] ?? 0);
                    if ($booking_currency === 'riel') {
                        $price /= $exchange_rate;
                    }
                    $settingModel->setValue($key, $price);
                }
            }

            $_SESSION['table_prices_save_status'] = ['saved' => true];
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
                $pricePerHour = $table['day_type'] === 'weekend' ? $weekendPrice : ($table['day_type'] === 'holiday' ? $holidayPrice : $normalPrice);
                
                // Get shift price
                $shiftId = $table['shift_id'] ?? null;
                $shiftPrice = 0;
                if ($shiftId) {
                    $shiftPrice = $setting->getValue('shift_price_' . $shiftId);
                    if (empty($shiftPrice)) $shiftPrice = 0;
                }

                // Calculate price per hour
                $dayTypePrice = 0;
                if ($table['day_type'] === 'weekend') {
                    $dayTypePrice = $weekendPrice;
                } elseif ($table['day_type'] === 'holiday') {
                    $dayTypePrice = $holidayPrice;
                }
                $pricePerHour = $shiftPrice + $dayTypePrice;
                
                $start = strtotime($table['start_time']);
                $now = time();
                $durationMinutes = round(($now - $start) / 60);
                $totalPrice = $pricePerHour * ($durationMinutes / 60);
                
                $currentSale = [
                    'table_name' => $table['name'],
                    'sport_type' => $table['sport_type'],
                    'day_type' => $table['day_type'],
                    'start_time' => $table['start_time'],
                    'duration_minutes' => $durationMinutes,
                    'price_per_hour' => $pricePerHour,
                    'total_price' => $totalPrice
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
                'shift_id' => $sale['shift_id'] ?? null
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