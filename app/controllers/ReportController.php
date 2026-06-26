<?php

class ReportController {
    public function index() {
        require_once __DIR__ . '/../models/Product.php';
        require_once __DIR__ . '/../models/Category.php';

        $productModel = new Product();
        $categoryModel = new Category();

    $products = $productModel->getAll();
    $categories = $categoryModel->getAll();

    // Filter by category if selected
        $selectedCategory = $_GET['category'] ?? '';
        if ($selectedCategory !== '') {
            $products = array_filter($products, function($p) use ($selectedCategory) {
                return ($p['category_id'] ?? null) == $selectedCategory;
            });
        }

        // Filter by date range if selected (this filtering is for product creation date)
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        if ($startDate && $endDate) {
            $products = array_filter($products, function($p) use ($startDate, $endDate) {
                $createdAt = $p['created_at'] ?? null;
                if ($createdAt) {
                    $date = strtotime($createdAt);
                    return $date >= strtotime($startDate) && $date <= strtotime($endDate . ' 23:59:59');
                }
                return false; // Exclude products without creation date
            });
        }

        // Calculate totals and also prepare to include sales data (sold qty and sales total)
        $totalStockValue = 0;
        $totalItems = 0;
        $lowStockProducts = [];

        // Prepare sales aggregation for the selected date range (if given)
        $salesMap = [];
        $totalSoldQty = 0;
        $totalSalesValue = 0.0;
        if ($startDate && $endDate) {
            require_once __DIR__ . '/../models/Database.php';
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT product_id, SUM(quantity) as sold_qty, SUM(quantity * price) as sales_total FROM transactions WHERE DATE(date) BETWEEN ? AND ? GROUP BY product_id";
            $stmt = $db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('ss', $startDate, $endDate);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($row = $res->fetch_assoc()) {
                    $pid = intval($row['product_id']);
                    $sold = intval($row['sold_qty']);
                    $sales = floatval($row['sales_total']);
                    $salesMap[$pid] = ['sold_qty' => $sold, 'sales_total' => $sales];
                    $totalSoldQty += $sold;
                    $totalSalesValue += $sales;
                }
            }
        }

        // Fetch transactions for Stock In/Out tab (stock-out comes from POS sales transactions only)
        $transactions = [];
        $stockIoStartDate = $_GET['stock_io_start_date'] ?? $startDate;
        $stockIoEndDate = $_GET['stock_io_end_date'] ?? $endDate;
        if (file_exists(__DIR__ . '/../models/Transaction.php')) {
            require_once __DIR__ . '/../models/Transaction.php';
            $transactionModel = new Transaction();
            if ($stockIoStartDate && $stockIoEndDate) {
                $transactions = $transactionModel->getByDateRange($stockIoStartDate, $stockIoEndDate);
            } else {
                // default to recent transactions (last 7 days)
                $transactions = $transactionModel->getRecent(168);
            }
            // Filter to only POS sales (transactions with shift_id not null)
            $transactions = array_filter($transactions, function($t) {
                return !empty($t['shift_id']);
            });
        }
        // Fetch stock-in movements
        $stockIns = [];
        if (file_exists(__DIR__ . '/../models/StockMovement.php')) {
            require_once __DIR__ . '/../models/StockMovement.php';
            $smModel = new StockMovement();
            if ($stockIoStartDate && $stockIoEndDate) {
                $stockIns = $smModel->getByDateRange($stockIoStartDate, $stockIoEndDate, 'in');
            } else {
                $stockIns = $smModel->getRecent(168, 'in');
            }
        }

        foreach ($products as &$product) {
            $stock = intval($product['stock']);
            $price = floatval($product['price']);
            $totalStockValue += $stock * $price;
            $totalItems += $stock;
            if ($stock < 10) {
                $lowStockProducts[] = $product;
            }
            // attach sales data (default 0)
            $pid = intval($product['id']);
            $product['sold_qty'] = $salesMap[$pid]['sold_qty'] ?? 0;
            $product['sales_total'] = $salesMap[$pid]['sales_total'] ?? 0.0;
        }
        unset($product);

        include __DIR__ . '/../views/report.php';
    }
}
?>