<?php
require_once __DIR__ . '/../models/GameTable.php';

class MobileController {
    public function bookTable() {
        $tableModel = new GameTable();
        $tables = $tableModel->getAll();

        include __DIR__ . '/../views/mobile/book_table.php';
    }
}