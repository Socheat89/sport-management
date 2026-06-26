<?php
require_once __DIR__ . '/Database.php';

class Product {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `products` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `stock` INT NOT NULL DEFAULT 0,
            `image` VARCHAR(500) DEFAULT NULL,
            `image_data` LONGBLOB DEFAULT NULL,
            `mime_type` VARCHAR(100) DEFAULT NULL,
            `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `discount` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `category_id` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        
        // Ensure columns exist in case table was created without them
        $this->db->query("ALTER TABLE products ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        $this->db->query("ALTER TABLE products ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }

    public function getAll() {
        $result = $this->db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getFiltered($search = '', $category_id = null) {
        $query = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($search)) {
            $query .= " AND LOWER(p.name) LIKE LOWER(?)";
            $params[] = '%' . $search . '%';
            $types .= 's';
        }

        if (!empty($category_id)) {
            $query .= " AND p.category_id = ?";
            $params[] = $category_id;
            $types .= 'i';
        }

        $stmt = $this->db->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function create($name, $stock = 0, $image = '', $imageData = null, $mimeType = null, $price = 0, $discount = 0, $is_active = 1, $category_id = null) {
        $stmt = $this->db->prepare("INSERT INTO products (name, stock, image, image_data, mime_type, price, discount, is_active, category_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sisssddii", $name, $stock, $image, $imageData, $mimeType, $price, $discount, $is_active, $category_id);
        if ($stmt->execute()) {
            $insertId = $this->db->insert_id;
            if ($insertId > 0 && $stock > 0) {
                // Log initial stock as stock-in
                if (file_exists(__DIR__ . '/StockMovement.php')) {
                    require_once __DIR__ . '/StockMovement.php';
                    $sm = new StockMovement();
                    $user = $_SESSION['user']['username'] ?? null;
                    $sm->create($insertId, 'in', intval($stock), 'Initial stock on create', $user);
                }
            }
            return $insertId;
        } else {
            return false;
        }
    }

    public function update($id, $name, $stock, $image, $imageData, $mimeType, $price, $discount, $is_active, $category_id = null) {
        $stmt = $this->db->prepare("UPDATE products SET name = ?, stock = ?, image = ?, image_data = ?, mime_type = ?, price = ?, discount = ?, is_active = ?, category_id = ? WHERE id = ?");
        $stmt->bind_param("sisssddiii", $name, $stock, $image, $imageData, $mimeType, $price, $discount, $is_active, $category_id, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        // First, delete related transactions to avoid foreign key constraint
        $stmt = $this->db->prepare("DELETE FROM transactions WHERE product_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Then delete the product
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>