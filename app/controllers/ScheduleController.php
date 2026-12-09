<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/GameTable.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/SportsShift.php';
require_once __DIR__ . '/../models/Transaction.php';

class ScheduleController {
    public function index() {
        // Always check for active schedule session in database and update session
        require_once __DIR__ . '/../models/Setting.php';
        $setting = new Setting();
        $activeSession = $setting->getValue('active_schedule_session');
        if (!empty($activeSession)) {
            $sessionData = json_decode($activeSession, true);
            if ($sessionData) {
                $_SESSION['schedule_session'] = $sessionData;
            }
        }
        $eventModel = new Event();
        $events = $eventModel->getAll();
        $tableModel = new GameTable();
        // If a schedule session (shift) is active in session, only show tables for that shift.
        // Otherwise fall back to showing all non-archived tables.
        if (!empty($_SESSION['schedule_session']) && !empty($_SESSION['schedule_session']['shift_id']) && $_SESSION['schedule_session']['shift_id'] > 0) {
            $shiftId = intval($_SESSION['schedule_session']['shift_id']);
            $tables = $tableModel->getTablesByShift($shiftId);
            // If no tables found for this shift, fall back to showing all tables
            if (empty($tables)) {
                $tables = $tableModel->getAll();
            }
        } else {
            $tables = $tableModel->getAll();
        }
        // Determine unavailable table numbers (running or booked)
        $unavailableTables = [];
        foreach ($tables as $table) {
            if ($table['is_running'] || $table['status'] == 'booked') {
                $unavailableTables[$table['table_number']] = true;
            }
        }
        $userModel = new User();
        $users = $userModel->getByRole('pos');
        $shiftModel = new SportsShift();
        $activeShifts = $shiftModel->getActive();
        include __DIR__ . '/../views/schedule/index.php';
    }

    public function edit() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ?action=schedule');
            exit;
        }
        $eventModel = new Event();
        $event = $eventModel->getById(intval($id));
        if (!$event) {
            header('Location: ?action=schedule');
            exit;
        }
        include __DIR__ . '/../views/schedule/edit.php';
    }

    public function editTable() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ?action=schedule');
            exit;
        }
        $tableModel = new GameTable();
        $table = $tableModel->getById(intval($id));
        if (!$table || $table['is_running']) {
            header('Location: ?action=schedule');
            exit;
        }
        $shiftModel = new SportsShift();
        $shifts = $shiftModel->getActive();
        include __DIR__ . '/../views/schedule/edit_table.php';
    }

    public function shiftReport() {
        require_once __DIR__ . '/../models/Setting.php';
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;
        $shiftModel = new SportsShift();
        $shifts = $shiftModel->getAll();
        $shiftTotals = [];
        $tableModel = new GameTable();
        foreach ($shifts as $shift) {
            $sales = $tableModel->getSalesByShift($shift['id']);
            // Filter by date if provided
            if ($dateFrom || $dateTo) {
                $sales = array_filter($sales, function($sale) use ($dateFrom, $dateTo) {
                    $saleDate = date('Y-m-d', strtotime($sale['stop_time']));
                    if ($dateFrom && $saleDate < $dateFrom) return false;
                    if ($dateTo && $saleDate > $dateTo) return false;
                    return true;
                });
            }
            $total = array_sum(array_column($sales, 'total_price'));
            $shiftTotals[] = [
                'shift' => $shift,
                'total_sales' => $total,
                'sales_count' => count($sales)
            ];
        }
        include __DIR__ . '/../views/schedule/shift_report.php';
    }

    // Page for closing a shift: show both POS transactions and table bookings/sales
    public function shiftClose() {
        $shiftId = $_GET['shift_id'] ?? null;
        $shiftModel = new SportsShift();
        $shift = $shiftId ? $shiftModel->getById(intval($shiftId)) : null;

        $transactionModel = new Transaction();
        $tableModel = new GameTable();

        if ($shiftId) {
            $transactions = $transactionModel->getByShiftId(intval($shiftId));
            $tableSales = $tableModel->getSalesByShift(intval($shiftId));
        } else {
            // fallback: recent POS transactions and all table sales
            $transactions = $transactionModel->getRecent(24);
            $tableSales = $tableModel->getAllSales();
        }

        // compute totals
        $totalPos = 0;
        foreach ($transactions as $t) {
            $qty = isset($t['quantity']) ? intval($t['quantity']) : 1;
            $price = isset($t['price']) ? floatval($t['price']) : 0;
            $totalPos += $price * $qty;
        }
        $totalTable = array_sum(array_column($tableSales, 'total_price'));
        $grandTotal = $totalPos + $totalTable;

        include __DIR__ . '/../views/schedule/shift_close.php';
    }

    public function tableList() {
        require_once __DIR__ . '/../models/TableSale.php';
        $tableSaleModel = new TableSale();
        $tableSales = $tableSaleModel->getAll();
        
        // Get user preferences
        $userId = $_SESSION['user']['id'] ?? null;
        $userPrefs = ['filter' => 'all', 'sort' => 'month_desc'];
        if ($userId) {
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();
            $userPrefs = $userModel->getTableListPreferences($userId);
        }
        
        // Use GET params or user preferences
        $filter = $_GET['filter'] ?? $userPrefs['filter'];
        $sort = $_GET['sort'] ?? $userPrefs['sort'];
        
        // Update preferences if changed via GET
        if ($userId && (isset($_GET['filter']) || isset($_GET['sort']))) {
            $newFilter = $_GET['filter'] ?? $userPrefs['filter'];
            $newSort = $_GET['sort'] ?? $userPrefs['sort'];
            if ($newFilter !== $userPrefs['filter'] || $newSort !== $userPrefs['sort']) {
                $userModel = new User();
                $userModel->updateTableListPreferences($userId, $newFilter, $newSort);
            }
        }
        
        // Filter by day type if specified
        if ($filter !== 'all') {
            $tableSales = array_filter($tableSales, function($sale) use ($filter) {
                return ($sale['day_type'] ?? 'normal') === $filter;
            });
        }
        
        // Pagination
        $limit = 20; // Number of records per page
        $page = $_GET['page'] ?? 1;
        $page = max(1, intval($page));
        $totalCount = count($tableSales);
        $totalPages = ceil($totalCount / $limit);
        $offset = ($page - 1) * $limit;
        $tableSales = array_slice($tableSales, $offset, $limit);
        
        include __DIR__ . '/../views/schedule/table_list.php';
    }

    public function deleteTableSale() {
        // Check if user is admin/super_admin or has schedule permission
        $role = $_SESSION['user']['role'] ?? '';
        $perms = $_SESSION['user']['sidebar_permissions'] ?? [];
        if (!isset($_SESSION['user']) || (!in_array($role, ['admin', 'super_admin']) && !in_array('schedule', $perms))) {
            $_SESSION['error'] = 'អ្នកមិនមានសិទ្ធិលុបទិន្នន័យនេះទេ';
            header('Location: ?action=table_list');
            exit;
        }

        $id = $_POST['id'] ?? 0;
        if (!$id) {
            $_SESSION['error'] = 'លេខសម្គាល់មិនត្រឹមត្រូវ';
            header('Location: ?action=table_list');
            exit;
        }

        require_once __DIR__ . '/../models/TableSale.php';
        $tableSaleModel = new TableSale();

        if ($tableSaleModel->delete($id)) {
            $_SESSION['success'] = 'លុបទិន្នន័យការលក់តារាងដោយជោគជ័យ';
        } else {
            $_SESSION['error'] = 'មានបញ្ហាក្នុងការលុបទិន្នន័យ';
        }

        header('Location: ?action=table_list');
        exit;
    }

    public function shiftCloseReceipt() {
        $shiftId = $_GET['shift_id'] ?? null;
        $filterDate = $_GET['filter_date'] ?? null;
        $shiftModel = new SportsShift();
        $shift = $shiftId ? $shiftModel->getById(intval($shiftId)) : null;

        $transactionModel = new Transaction();
        $tableModel = new GameTable();
        $tableSaleModel = new TableSale();

        if (empty($filterDate) && empty($shiftId)) {
            $filterDate = date('Y-m-d');
        }

        if ($filterDate) {
            // Filter by date - get all transactions and table sales for the specified date
            $transactions = $transactionModel->getByDateRange($filterDate, $filterDate);
            $tableSales = $tableSaleModel->getByDateRange($filterDate, $filterDate);
        } elseif ($shiftId) {
            $transactions = $transactionModel->getByShiftId(intval($shiftId));
            $tableSales = $tableModel->getSalesByShift(intval($shiftId));
        } else {
            // fallback (should not reach here if $filterDate is defaulted above)
            $transactions = $transactionModel->getRecent(24);
            $tableSales = $tableSaleModel->getByDateRange(date('Y-m-d'), date('Y-m-d'));
        }

        // compute totals
        $totalPos = 0;
        foreach ($transactions as $t) {
            $qty = isset($t['quantity']) ? intval($t['quantity']) : 1;
            $price = isset($t['price']) ? floatval($t['price']) : 0;
            $totalPos += $price * $qty;
        }
        $totalTable = array_sum(array_column($tableSales, 'total_price'));
        $grandTotal = $totalPos + $totalTable;

        include __DIR__ . '/../views/schedule/shift_close_receipt.php';
    }
}
?>