<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/GameTable.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/SportsShift.php';
require_once __DIR__ . '/../models/Transaction.php';

class ScheduleController {
    public function index() {
        $eventModel = new Event();
        $events = $eventModel->getAll();
        $tableModel = new GameTable();
        $tables = $tableModel->getAll();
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
        include __DIR__ . '/../views/schedule/table_list.php';
    }
}
?>