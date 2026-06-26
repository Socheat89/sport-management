<?php
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/TableSale.php';

class SaleController {
    public function saleReport() {
        $tableSaleModel = new TableSale();
        $start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
        $end = $_GET['end'] ?? date('Y-m-d');
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        // Load table_sales rows
        $tableSales = $tableSaleModel->getByDateRange($start, $end, $seller);
        // Also load any game_tables rows that have total_price set (some flows save totals on game_tables)
        $gameTableSales = $tableSaleModel->getGameTableSalesByDateRange($start, $end, $seller);

        // Build a set of existing table_sales keys (table_id + stop_date) so we prefer table_sales
        $seenKeys = [];
        foreach ($tableSales as $tsRow) {
            $tId = $tsRow['table_id'] ?? ($tsRow['table_id'] ?? null);
            $stop = $tsRow['stop_time'] ?? $tsRow['created_at'] ?? null;
            $stopDate = $stop ? date('Y-m-d', strtotime($stop)) : null;
            if ($tId && $stopDate) {
                $seenKeys[$tId . '|' . $stopDate] = true;
            }
        }

        // Normalize and merge game_table rows into the same shape as table_sales rows
        foreach ($gameTableSales as $g) {
            // If there's already a table_sales entry for the same table and day, skip the game_tables row
            $gTableId = $g['table_id'] ?? null;
            $gDate = isset($g['created_at']) ? date('Y-m-d', strtotime($g['created_at'])) : null;
            if ($gTableId && $gDate && isset($seenKeys[$gTableId . '|' . $gDate])) {
                continue;
            }
            $mapped = [];
            $mapped['table_id'] = $g['table_id'];
            $mapped['table_name'] = $g['table_name'];
            $mapped['sport_type'] = $g['sport_type'] ?? null;
            $mapped['day_type'] = $g['day_type'] ?? null;
            // Use created_at as stop_time for these entries
            $mapped['stop_time'] = $g['created_at'] ?? null;
            $mapped['start_time'] = $g['start_time'] ?? null;
            $mapped['duration_minutes'] = intval($g['duration_minutes'] ?? 0);
            // Prefer DB-stored price components when available
            $mapped['original_price'] = floatval($g['original_price'] ?? 0);
            $mapped['added_price'] = floatval($g['added_price'] ?? 0);
            // price_per_hour may not be stored on game_tables; leave as null so view can decide
            $mapped['price_per_hour'] = isset($g['price_per_hour']) ? floatval($g['price_per_hour']) : null;
            $mapped['total_price'] = floatval($g['total_price'] ?? 0);
            $mapped['processed_by'] = $g['processed_by'] ?? null;
            $mapped['shift_id'] = $g['shift_id'] ?? null;
            $mapped['created_at'] = $g['created_at'] ?? null;
            $tableSales[] = $mapped;
        }

        // Calculate totals (sum of total_price across merged rows)
        $totalSales = 0.0;
        foreach ($tableSales as $t) {
            $totalSales += floatval($t['total_price'] ?? 0);
        }
        
        include __DIR__ . '/../views/sale/sale_report.php';
    }

    public function salesTransaction() {
        $transactionModel = new Transaction();
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        $transactions = $transactionModel->getAll($seller);
        
        include __DIR__ . '/../views/sale/sales_transaction.php';
    }

    public function invoice() {
        $transactionModel = new Transaction();
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        $transactions = $transactionModel->getAll($seller);
        
        // Group transactions by date
        $invoices = [];
        foreach ($transactions as $trans) {
            $date = date('Y-m-d', strtotime($trans['date']));
            if (!isset($invoices[$date])) {
                $invoices[$date] = [];
            }
            $invoices[$date][] = $trans;
        }
        
        include __DIR__ . '/../views/sale/invoice.php';
    }

    public function invoiceDetail() {
        $date = $_GET['date'] ?? '';
        if (!$date) {
            header('Location: ?action=invoice');
            exit;
        }
        
        $transactionModel = new Transaction();
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        $transactions = $transactionModel->getByDateRange($date, $date, $seller);
        
        $totalAmount = 0;
        $totalQty = 0;
        foreach ($transactions as $t) {
            $totalAmount += $t['price'] * $t['quantity'];
            $totalQty += $t['quantity'];
        }
        
        include __DIR__ . '/../views/sale/invoice_detail.php';
    }

    public function combinedReport() {
        // Combined sales aggregation + transactions list with optional filters
        $transactionModel = new Transaction();
        $productModel = new Product();

        $start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
        $end = $_GET['end'] ?? date('Y-m-d');
        $seller = $_GET['seller'] ?? null;

        // Detailed transactions in the range (POS transactions)
        $transactions = $transactionModel->getByDateRange($start, $end, $seller ?: null);

        // Also load table sales (bookings/table charges) and merge them into transactions
        $tableSaleModel = new TableSale();
        $tableSales = $tableSaleModel->getByDateRange($start, $end, $seller ?: null);

        // Load shifts for table sales
        require_once __DIR__ . '/../models/SportsShift.php';
        $shiftModel = new SportsShift();
        $allShifts = $shiftModel->getAll();
        $shiftMap = [];
        foreach ($allShifts as $shift) {
            $shiftMap[$shift['id']] = $shift['name'];
        }

        foreach ($tableSales as $ts) {
            // Map table sale to a transaction-like row so it appears in the detailed list
            // Use duration in hours as quantity and price as price_per_hour so aggregation shows hours (h)
            $durationMinutes = intval($ts['duration_minutes'] ?? 0);
            $hours = $durationMinutes / 60;
            $pricePerHour = floatval($ts['price_per_hour'] ?? ($ts['total_price'] ?? 0));
            $shiftName = isset($ts['shift_id']) && isset($shiftMap[$ts['shift_id']]) ? $shiftMap[$ts['shift_id']] : 'N/A';
            $tableName = ($ts['table_name'] ?? ($ts['table_id'] ?? ''));
            $productName = 'Table: ' . $tableName . ' (Shift: ' . $shiftName . ')';
            $transactions[] = [
                'date' => $ts['stop_time'] ?? ($ts['created_at'] ?? null),
                'product_name' => $productName,
                'product_id' => null,
                'quantity' => $hours > 0 ? $hours : 1,
                'price' => $pricePerHour,
                'seller_name' => $ts['processed_by'] ?? '',
                'table_id' => $ts['table_id'] ?? null,
                'is_table_sale' => true,
                'total_price' => floatval($ts['total_price'] ?? ($pricePerHour * $hours))
            ];
        }

        // Aggregate by product
        $aggregates = [];
        $totalQty = 0;
        $totalSales = 0.0;
        foreach ($transactions as $t) {
            $qty = intval($t['quantity']);
            $lineTotal = floatval($t['price']) * $qty;

            // Decide aggregate key: use product_id when available, otherwise table key
            if (!empty($t['product_id'])) {
                $pid = 'P' . intval($t['product_id']);
                $label = $productModel->getById(intval($t['product_id']))['name'] ?? ($t['product_name'] ?? 'Unknown');
                $priceVal = floatval($t['price']);
            } else {
                // table sale or misc - use table id as key
                $tblId = $t['table_id'] ?? 'misc';
                $pid = 'T' . ($tblId === null ? 'misc' : intval($tblId));
                $label = $t['product_name'] ?? ('Table: ' . ($tblId ?? ''));
                // For table sales we treat the whole total as price for qty=1
                $priceVal = floatval($t['price']);
            }

            if (!isset($aggregates[$pid])) {
                $aggregates[$pid] = [
                    'product_id' => $pid,
                    'product_name' => $label,
                    'sold_qty' => 0,
                    'sales_total' => 0.0,
                    'price' => $priceVal
                ];
            }
            $aggregates[$pid]['sold_qty'] += $qty;
            $aggregates[$pid]['sales_total'] += $lineTotal;
            $totalQty += $qty;
            $totalSales += $lineTotal;
        }

        // Convert aggregates to indexed array for sorting
        $aggregates = array_values($aggregates);

        // Get list of sellers for filter (from transactions)
        $sellers = [];
        foreach ($transactions as $t) {
            $s = $t['seller_name'] ?? '';
            if ($s && !in_array($s, $sellers)) $sellers[] = $s;
        }

        // Sort aggregates by sales_total desc
        usort($aggregates, function($a, $b){ return $b['sales_total'] <=> $a['sales_total']; });

        // Calculate shift totals
        require_once __DIR__ . '/../models/SportsShift.php';
        require_once __DIR__ . '/../models/GameTable.php';
        $shiftModel = new SportsShift();
        $shifts = $shiftModel->getAll();
        $shiftTotals = [];
        $gameTableModel = new GameTable();
        foreach ($shifts as $shift) {
            $sales = $gameTableModel->getSalesByShift($shift['id']);
            // Filter by date range
            $filteredSales = array_filter($sales, function($sale) use ($start, $end) {
                $saleDate = date('Y-m-d', strtotime($sale['stop_time']));
                return $saleDate >= $start && $saleDate <= $end;
            });
            $total = array_sum(array_column($filteredSales, 'total_price'));
            $shiftTotals[] = [
                'shift' => $shift,
                'total_sales' => $total,
                'sales_count' => count($filteredSales)
            ];
        }

        include __DIR__ . '/../views/sale/combined_report.php';
    }
}