<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Shift.php';

class POSController {
    public function index() {
        $shiftModel = new Shift();
        $openShift = $shiftModel->getOpenShift();
        $shiftOpened = $openShift !== null;
        if ($shiftOpened) {
            $_SESSION['pos_shift'] = $openShift;
            $timestamp = strtotime($openShift['opened_at']);
            if ($timestamp <= 0) {
                $timestamp = time();
            }
            $_SESSION['pos_shift']['opened_at_timestamp'] = $timestamp;
        }
        $posUsers = [];
        if (!$shiftOpened) {
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();
            $allUsers = $userModel->getAll();
            $posUsers = array_filter($allUsers, function($u) {
                return $u['role'] === 'pos';
            });
        }

        $productModel = new Product();
        $products = $productModel->getAll();
        $categoryModel = new Category();
        $categories = $categoryModel->getAll();
        $transactionModel = new Transaction();
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        if ($shiftOpened) {
            $transactions = $transactionModel->getByShiftId($openShift['id'], $openShift['opened_at'], $seller);
        } else {
            $transactions = [];
        }
        $closedShifts = $shiftModel->getClosedShiftsToday();
        require_once __DIR__ . '/../models/GameTable.php';
        $tableModel = new GameTable();
        $tables = $tableModel->getAll();
        include __DIR__ . '/../views/pos/main.php';
    }

    public function openShift() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $shiftModel = new Shift();
            if ($shiftModel->getOpenShift()) {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    echo json_encode(['success' => false, 'message' => 'A shift is already open']);
                } else {
                    header('Location: ?action=pos&error=A shift is already open');
                }
                exit;
            }
            $cashierId = intval($_POST['cashier_id'] ?? 0);
            $startingCash = floatval($_POST['starting_cash'] ?? 0);
            $startingCurrency = $_POST['starting_currency'] ?? 'riel';
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();
            $cashier = $userModel->getById($cashierId);
            if ($cashier && $cashier['role'] === 'pos') {
                $shiftId = $shiftModel->open($cashierId, $cashier['username'], $startingCash, $startingCurrency);
                if ($shiftId) {
                    $_SESSION['pos_shift'] = [
                        'id' => $shiftId,
                        'cashier_id' => $cashierId,
                        'cashier_name' => $cashier['username'],
                        'starting_cash' => $startingCash,
                        'starting_currency' => $startingCurrency,
                        'opened_at' => date('Y-m-d H:i:s'),
                        'opened_at_timestamp' => time()
                    ];
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        echo json_encode(['success' => true]);
                    } else {
                        header('Location: ?action=pos');
                    }
                    exit;
                } else {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        echo json_encode(['success' => false, 'message' => 'Failed to open shift']);
                    } else {
                        header('Location: ?action=pos&error=Failed to open shift');
                    }
                    exit;
                }
            } else {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    echo json_encode(['success' => false, 'message' => 'Invalid cashier']);
                } else {
                    header('Location: ?action=pos&error=Invalid cashier');
                }
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    public function closeShift() {
        try {
            if (isset($_SESSION['pos_shift'])) {
                $shiftId = $_SESSION['pos_shift']['id'];
                $shiftModel = new Shift();
                $closedBy = $_SESSION['user']['username'] ?? null;
                $shiftModel->close($shiftId, $closedBy);
                // Calculate net cash
                $db = Database::getInstance()->getConnection();
                $openedAt = $_SESSION['pos_shift']['opened_at'];
                $cashierName = $_SESSION['pos_shift']['cashier_name'];
                $stmt = $db->prepare("SELECT SUM(price * quantity) as total_sales FROM transactions WHERE shift_id = ? OR (shift_id IS NULL AND date >= ? AND seller_name = ?)");
                $stmt->bind_param("iss", $shiftId, $openedAt, $cashierName);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $totalSales = (float)($row['total_sales'] ?? 0);
                // Add table sales
                $stmt2 = $db->prepare("SELECT SUM(total_price) as total FROM table_sales WHERE processed_by = ? AND stop_time >= ?");
                $stmt2->bind_param("ss", $cashierName, $openedAt);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                $row2 = $result2->fetch_assoc();
                $tableSales = (float)($row2['total'] ?? 0);
                $totalSales += $tableSales;
                $totalSpent = 0; // For now, no expenses
                $startingCash = (float)$_SESSION['pos_shift']['starting_cash'];
                $netCash = $startingCash + $totalSales - $totalSpent;
                $_SESSION['last_closing_cash'] = $netCash;
                $duration_seconds = time() - $_SESSION['pos_shift']['opened_at_timestamp'];
                // Store summary data in db
                $stmt3 = $db->prepare("UPDATE shifts SET total_sales = ?, total_spent = ?, net_cash = ?, duration_seconds = ? WHERE id = ?");
                $stmt3->bind_param("dddii", $totalSales, $totalSpent, $netCash, $duration_seconds, $shiftId);
                $stmt3->execute();

                // Telegram Notification for Shift Close
                $durationFormatted = gmdate('H:i:s', $duration_seconds);
                // Telegram Notification for Shift Close
                $durationFormatted = gmdate('H:i:s', $duration_seconds);
                $variables = [
                    'cashier_name' => $closedBy ?: 'Unknown',
                    'total_sales' => number_format($totalSales, 2),
                    'duration' => $durationFormatted,
                    'net_cash' => number_format($netCash, 2)
                ];
                $default = "🏁 <b>បិទវេនការងារ</b>\n👤 អ្នកបិទវេន: {cashier_name}\n💵 លក់បានសរុប: {total_sales} USD\n⏱️ រយៈពេលវេន: {duration}\n💰 សាច់ប្រាក់ក្នុងថត: {net_cash} USD";
                TelegramHelper::sendTemplated('shift', $variables, $default);

                // Unset shift
                unset($_SESSION['pos_shift']);
                echo json_encode(['success' => true]);
                exit;
            }
            echo json_encode(['success' => false, 'message' => 'No shift opened']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

    public function getShiftSummary() {
        try {
            $shiftModel = new Shift();
            $openShift = $shiftModel->getOpenShift();
            if (!$openShift) {
                echo json_encode(['success' => false, 'message' => 'No shift opened']);
                exit;
            }
            $openedAt = $openShift['opened_at'];
            $cashierName = $openShift['cashier_name'];
            $shiftId = $openShift['id'];
            $openedTimestamp = isset($_SESSION['pos_shift']['opened_at_timestamp']) ? $_SESSION['pos_shift']['opened_at_timestamp'] : strtotime($openedAt);
            if ($openedTimestamp <= 0) {
                $openedTimestamp = time();
            }
            $duration = gmdate('H:i:s', time() - $openedTimestamp);
            require_once __DIR__ . '/../models/Database.php';
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE t.shift_id = ? ORDER BY t.date DESC");
            $stmt->bind_param("i", $shiftId);
            $stmt->execute();
            $result = $stmt->get_result();
            $transactions = $result->fetch_all(MYSQLI_ASSOC);
            
            // Set product_name to 'Unknown' if null
            foreach ($transactions as &$trans) {
                if ($trans['product_name'] === null) {
                    $trans['product_name'] = 'Unknown';
                }
            }
            
            // Format dates
            foreach ($transactions as &$trans) {
                $trans['date'] = date('d-m-Y g:i A', strtotime($trans['date']));
            }
            
            $totalSales = 0;
            foreach ($transactions as $t) {
                $totalSales += (float)$t['price'] * (int)$t['quantity'];
            }
            // Add table sales
            $stmt2 = $db->prepare("SELECT SUM(total_price) as total FROM table_sales WHERE processed_by = ? AND stop_time >= ?");
            $stmt2->bind_param("ss", $cashierName, $openedAt);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $row2 = $result2->fetch_assoc();
            $tableSales = (float)($row2['total'] ?? 0);
            $totalSales += $tableSales;
            $totalSpent = 0; // For now, no expenses tracked
            $startingCash = (float)$openShift['starting_cash'];
            $startingCurrency = $openShift['starting_currency'];
            echo json_encode([
                'success' => true,
                'starting_cash' => $startingCash,
                'starting_currency' => $startingCurrency,
                'total_sales' => $totalSales,
                'total_spent' => $totalSpent,
                'opened_at' => $openedAt,
                'duration' => $duration,
                'transactions' => $transactions
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    public function checkout() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $items = $data['items'] ?? [];
            $tableId = intval($data['table_id'] ?? 0);
            $receiptNumber = intval($data['receipt_number'] ?? 0);
            $shiftModel = new Shift();
            $openShift = $shiftModel->getOpenShift();
            if (empty($items) || !$openShift) {
                echo json_encode(['success' => false, 'message' => 'No items or no shift opened']);
                exit;
            }
            if ($tableId > 0 && ($receiptNumber <= 0 || $receiptNumber > 3)) {
                echo json_encode(['success' => false, 'message' => 'Please select valid receipt number (1-3)']);
                exit;
            }
            $transactionModel = new Transaction();
            $productModel = new Product();
            $shiftId = $openShift['id'];
            $sellerName = $openShift['cashier_name'];
            foreach ($items as $item) {
                $product = $productModel->getById($item['id']);
                if (!$product || $product['stock'] < $item['qty']) {
                    echo json_encode(['success' => false, 'message' => 'Insufficient stock for ' . ($product['name'] ?? 'product')]);
                    exit;
                }
            }
            foreach ($items as $item) {
                $result = $transactionModel->sell($item['id'], $item['qty'], $item['price'], $sellerName, $shiftId, $tableId > 0 ? $tableId : null, $receiptNumber > 0 ? $receiptNumber : null);
                if ($result !== true) {
                    echo json_encode(['success' => false, 'message' => 'ការទូទាត់បរាជ័យ: ' . $result]);
                    exit;
                }
            }
            echo json_encode(['success' => true]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    public function returnTransaction() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['id'] ?? 0;
            $productId = $data['product_id'] ?? 0;
            $qty = $data['quantity'] ?? 0;
            $transactionModel = new Transaction();
            if ($transactionModel->returnItem($id, $productId, $qty)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to return item']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
        }
        exit;
    }

    public function uploadQR() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['qr_files'])) {
            require_once __DIR__ . '/../models/Setting.php';
            $setting = new Setting();
            $saved = false;
            if (method_exists($setting, 'saveQRs')) {
                // existing method present (call dynamically to avoid static analyzer errors)
                $saved = call_user_func([$setting, 'saveQRs'], $_FILES['qr_files']);
            } elseif (method_exists($setting, 'saveQRCodes')) {
                // alternative method name (call dynamically to avoid static analyzer errors)
                $saved = call_user_func([$setting, 'saveQRCodes'], $_FILES['qr_files']);
            } else {
                // fallback: save uploaded files directly to app/uploads/qr/
                $uploadDir = __DIR__ . '/../uploads/qr/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $files = $_FILES['qr_files'];
                $count = is_array($files['name']) ? count($files['name']) : 0;
                $saved = true;
                for ($i = 0; $i < $count; $i++) {
                    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                        $saved = false;
                        break;
                    }
                    $name = basename($files['name'][$i]);
                    $target = $uploadDir . $name;
                    if (!move_uploaded_file($files['tmp_name'][$i], $target)) {
                        $saved = false;
                        break;
                    }
                }
            }
            if ($saved) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save QR codes']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
        }
        exit;
    }
}
?>