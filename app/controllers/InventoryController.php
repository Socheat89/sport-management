<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';

class InventoryController {
    public function index() {
        $productModel = new Product();
        $products = $productModel->getAll();
        if (isset($_GET['low_stock'])) {
            $products = array_filter($products, function($p) {
                return intval($p['stock']) < 10;
            });
        }
        $categoryModel = new Category();
        $categories = $categoryModel->getAll();
        include __DIR__ . '/../views/inventory/list.php';
    }

    public function add() {
        $categoryModel = new Category();
        $categories = $categoryModel->getAll();
        include __DIR__ . '/../views/inventory/add.php';
    }

    public function edit() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ?action=inventory');
            exit;
        }
        $productModel = new Product();
        $product = $productModel->getById($id);
        if (!$product) {
            header('Location: ?action=inventory');
            exit;
        }
        $categoryModel = new Category();
        $categories = $categoryModel->getAll();
        // If partial requested (AJAX/modal), return only the form partial
        if (isset($_GET['partial'])) {
            include __DIR__ . '/../views/inventory/edit_form.php';
            return;
        }
        include __DIR__ . '/../views/inventory/edit.php';
    }

    public function categories() {
        $categoryModel = new Category();
        $categories = $categoryModel->getAll();
        include __DIR__ . '/../views/inventory/categories.php';
    }

    public function addCategory() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            if (!empty($name)) {
                $categoryModel = new Category();
                $categoryModel->create($name, $description);
            }
        }
        header('Location: ?action=categories');
        exit;
    }

    public function editCategory() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ?action=categories');
            exit;
        }
        $categoryModel = new Category();
        $category = $categoryModel->getById($id);
        if (!$category) {
            header('Location: ?action=categories');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            if (!empty($name)) {
                $categoryModel->update($id, $name, $description);
            }
            header('Location: ?action=categories');
            exit;
        }
        include __DIR__ . '/../views/inventory/edit_category.php';
    }

    public function deleteCategory() {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $categoryModel = new Category();
            $categoryModel->delete($id);
        }
        header('Location: ?action=categories');
        exit;
    }
}
?>