<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Setting.php';

class DashboardController {
    public function index() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $eventModel = new Event();
        $events = $eventModel->getAll();
        $productModel = new Product();
        $products = $productModel->getAll();
        $transactionModel = new Transaction();
        $seller = ($_SESSION['user']['role'] ?? '') === 'pos' ? $_SESSION['user']['username'] : null;
        $transactions = $transactionModel->getAll($seller);

        // Calculate counts and sales
        $productCount = count($products);
        $eventCount = count($events);
        $todaySales = $transactionModel->getTodaySales($seller);

        // Exchange rate
        $settingModel = new Setting();
        $exchangeRate = (float)($settingModel->getValue('exchange_rate') ?? ($_SESSION['exchange_rate'] ?? 4000));
        $_SESSION['exchange_rate'] = $exchangeRate;

        // Recent activity: last 5 transactions
        $recentActivity = array_slice(array_reverse($transactions), 0, 5);
        $recentActivity = array_map(function($t) {
            $er = (float)($_SESSION['exchange_rate'] ?? 4000);
            return [
                'time' => $t['date'],
                'message' => 'Sold product ID ' . $t['product_id'] . ' x' . $t['quantity'] . ' for ៛ ' . number_format(($t['price'] * $t['quantity']) * $er, 0)
            ];
        }, $recentActivity);

        include __DIR__ . '/../views/dashboard.php';
    }
}
?>