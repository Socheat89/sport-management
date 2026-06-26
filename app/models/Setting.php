<?php
require_once __DIR__ . '/Database.php';

class Setting {
    private $db;
    private $lastError = '';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `app_settings` (
            `name` VARCHAR(100) NOT NULL PRIMARY KEY,
            `filename` VARCHAR(255) DEFAULT NULL,
            `mime` VARCHAR(100) DEFAULT NULL,
            `data` LONGBLOB DEFAULT NULL,
            `value` TEXT DEFAULT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
    }

    private function ensureKVTable() {
        $result = $this->db->query("SHOW TABLES LIKE 'app_kv'");
        if ($result->num_rows == 0) {
            $sql = "CREATE TABLE `app_kv` (
                `name` VARCHAR(100) NOT NULL PRIMARY KEY,
                `value` TEXT DEFAULT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $res = $this->db->query($sql);
            if (!$res) {
                // Debug
                file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Failed to create app_kv table: ' . $this->db->error . "\n", FILE_APPEND);
            } else {
                // Debug
                file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - app_kv table ensured' . "\n", FILE_APPEND);
            }
        }
    }

    public function saveLogo($filename, $mime, $binaryData) {
        $this->ensureTable();
        $stmt = $this->db->prepare("INSERT INTO app_settings (`name`,`filename`,`mime`,`data`) VALUES ('logo', ?, ?, ?) ON DUPLICATE KEY UPDATE filename = VALUES(filename), mime = VALUES(mime), data = VALUES(data)");
        if (!$stmt) return false;
        // bind as string -- suitable for typical image sizes
        $stmt->bind_param('sss', $filename, $mime, $binaryData);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getLogo() {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT filename, mime, data FROM app_settings WHERE name = 'logo' LIMIT 1");
        if (!$stmt) return null;
        $stmt->execute();
        $filename = null;
        $mime = null;
        $data = null;
        $stmt->bind_result($filename, $mime, $data);
        if ($stmt->fetch()) {
            $stmt->close();
            return ['filename' => $filename, 'mime' => $mime, 'data' => $data];
        }
        $stmt->close();
        return null;
    }

    public function getQRSetting() {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT filename, mime, data FROM app_settings WHERE name = 'qr_setting' LIMIT 1");
        if (!$stmt) return null;
        $stmt->execute();
        $filename = null;
        $mime = null;
        $data = null;
        $stmt->bind_result($filename, $mime, $data);
        if ($stmt->fetch()) {
            $stmt->close();
            return ['filename' => $filename, 'mime' => $mime, 'data' => $data];
        }
        $stmt->close();
        return null;
    }

    private function ensureQRTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `qr_codes` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `filename` VARCHAR(255) DEFAULT NULL,
            `mime` VARCHAR(100) DEFAULT NULL,
            `data` LONGBLOB DEFAULT NULL,
            `name` VARCHAR(255) DEFAULT NULL,
            `order` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        // Add columns if not exist
        $this->db->query("ALTER TABLE qr_codes ADD COLUMN IF NOT EXISTS `name` VARCHAR(255) DEFAULT NULL");
        $this->db->query("ALTER TABLE qr_codes ADD COLUMN IF NOT EXISTS `order` INT DEFAULT 0");
    }

    public function saveQR($filename, $mime, $binaryData, $name = null, $order = null) {
        $this->ensureQRTable();
        $stmt = $this->db->prepare("INSERT INTO qr_codes (filename, mime, data, name, `order`) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) return false;
        $order = $order ?? 0;
        $stmt->bind_param('ssssi', $filename, $mime, $binaryData, $name, $order);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getQRs() {
        $this->ensureQRTable();
        $stmt = $this->db->prepare("SELECT id, filename, mime, data, name, `order` FROM qr_codes ORDER BY `order` ASC, created_at DESC");
        if (!$stmt) return [];
        $stmt->execute();
        $result = $stmt->get_result();
        $qrs = [];
        while ($row = $result->fetch_assoc()) {
            $qrs[] = $row;
        }
        $stmt->close();
        return $qrs;
    }

    public function updateQR($id, $filename = null, $mime = null, $binaryData = null, $name = null, $order = null) {
        $this->ensureQRTable();
        $sets = [];
        $types = '';
        $params = [];
        if ($filename !== null) {
            $sets[] = "filename = ?";
            $types .= 's';
            $params[] = $filename;
        }
        if ($mime !== null) {
            $sets[] = "mime = ?";
            $types .= 's';
            $params[] = $mime;
        }
        if ($binaryData !== null) {
            $sets[] = "data = ?";
            $types .= 's';
            $params[] = $binaryData;
        }
        if ($name !== null) {
            $sets[] = "name = ?";
            $types .= 's';
            $params[] = $name;
        }
        if ($order !== null) {
            $sets[] = "`order` = ?";
            $types .= 'i';
            $params[] = $order;
        }
        if (empty($sets)) return true;
        $sql = "UPDATE qr_codes SET " . implode(', ', $sets) . " WHERE id = ?";
        $types .= 'i';
        $params[] = $id;
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param($types, ...$params);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function deleteQR($id) {
        $this->ensureQRTable();
        $stmt = $this->db->prepare("DELETE FROM qr_codes WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function setValue($name, $value) {
        $this->ensureKVTable();
        $stmt = $this->db->prepare("INSERT INTO app_kv (`name`,`value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        if ($stmt) {
            $stmt->bind_param('ss', $name, $value);
            $res = $stmt->execute();
            if ($res) {
                $stmt->close();
                // Debug
                file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Set value: ' . $name . ' = ' . $value . "\n", FILE_APPEND);
                return true;
            }
            $this->lastError = $this->db->error;
            $stmt->close();
        } else {
            $this->lastError = $this->db->error;
        }

        // Fallback: try direct query (escaped) and capture any error
        $nameEsc = $this->db->real_escape_string($name);
        $valEsc = $this->db->real_escape_string($value);
        $q = "INSERT INTO app_kv (`name`,`value`) VALUES ('" . $nameEsc . "', '" . $valEsc . "') ON DUPLICATE KEY UPDATE value = VALUES(value)";
        $res2 = $this->db->query($q);
        if (!$res2) {
            $this->lastError = $this->db->error;
            // Debug
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Fallback failed for ' . $name . ': ' . $this->lastError . "\n", FILE_APPEND);
            return false;
        }
        // Debug
        file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Fallback set value: ' . $name . ' = ' . $value . "\n", FILE_APPEND);
        return true;
    }

    public function getValue($name) {
        $this->ensureKVTable();
        $stmt = $this->db->prepare("SELECT value FROM app_kv WHERE name = ? LIMIT 1");
        if (!$stmt) {
            // Debug
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Get value prepare failed for ' . $name . "\n", FILE_APPEND);
            return null;
        }
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $value = null;
        $stmt->bind_result($value);
        if ($stmt->fetch()) {
            $stmt->close();
            // Debug
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - Got value: ' . $name . ' = ' . $value . "\n", FILE_APPEND);
            return $value;
        }
        $stmt->close();
        // Debug
        file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' - No value found for ' . $name . "\n", FILE_APPEND);
        return null;
    }

    // Debug helpers
    public function getLastError() {
        return $this->db->error;
    }

    public function getAllKV() {
        $this->ensureKVTable();
        $res = $this->db->query("SELECT name, value, updated_at FROM app_kv");
        if (!$res) {
            $this->lastError = $this->db->error;
            return null;
        }
        $rows = [];
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function getErrno() {
        return $this->db->errno;
    }

    public function getAffectedRows() {
        return $this->db->affected_rows;
    }

    public function getDatabaseName() {
        $res = $this->db->query("SELECT DATABASE() as db");
        if ($res) {
            $r = $res->fetch_assoc();
            return $r['db'] ?? null;
        }
        $this->lastError = $this->db->error;
        return null;
    }

    private function ensurePosterTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `posters` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `filename` VARCHAR(255) DEFAULT NULL,
            `mime` VARCHAR(100) DEFAULT NULL,
            `data` LONGBLOB DEFAULT NULL,
            `name` VARCHAR(255) DEFAULT NULL,
            `order` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        // Add columns if not exist
        $this->db->query("ALTER TABLE posters ADD COLUMN IF NOT EXISTS `name` VARCHAR(255) DEFAULT NULL");
        $this->db->query("ALTER TABLE posters ADD COLUMN IF NOT EXISTS `order` INT DEFAULT 0");
    }

    public function savePoster($filename, $mime, $binaryData, $name = null, $order = null) {
        $this->ensurePosterTable();
        $stmt = $this->db->prepare("INSERT INTO posters (filename, mime, data, name, `order`) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) return false;
        $order = $order ?? 0;
        $stmt->bind_param('ssssi', $filename, $mime, $binaryData, $name, $order);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getPosters() {
        $this->ensurePosterTable();
        $stmt = $this->db->prepare("SELECT id, filename, mime, data, name, `order` FROM posters ORDER BY `order` ASC, created_at DESC");
        if (!$stmt) return [];
        $stmt->execute();
        $result = $stmt->get_result();
        $posters = [];
        while ($row = $result->fetch_assoc()) {
            $posters[] = $row;
        }
        $stmt->close();
        return $posters;
    }

    public function updatePoster($id, $filename = null, $mime = null, $binaryData = null, $name = null, $order = null) {
        $this->ensurePosterTable();
        $sets = [];
        $types = '';
        $params = [];
        if ($filename !== null) {
            $sets[] = "filename = ?";
            $types .= 's';
            $params[] = $filename;
        }
        if ($mime !== null) {
            $sets[] = "mime = ?";
            $types .= 's';
            $params[] = $mime;
        }
        if ($binaryData !== null) {
            $sets[] = "data = ?";
            $types .= 's';
            $params[] = $binaryData;
        }
        if ($name !== null) {
            $sets[] = "name = ?";
            $types .= 's';
            $params[] = $name;
        }
        if ($order !== null) {
            $sets[] = "`order` = ?";
            $types .= 'i';
            $params[] = $order;
        }
        if (empty($sets)) return true;
        $sql = "UPDATE posters SET " . implode(', ', $sets) . " WHERE id = ?";
        $types .= 'i';
        $params[] = $id;
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param($types, ...$params);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function deletePoster($id) {
        $this->ensurePosterTable();
        $stmt = $this->db->prepare("DELETE FROM posters WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function tableExists($tableName) {
        $t = $this->db->real_escape_string($tableName);
        $res = $this->db->query("SHOW TABLES LIKE '" . $t . "'");
        if ($res === false) {
            $this->lastError = $this->db->error;
            return false;
        }
        $rows = [];
        while ($r = $res->fetch_row()) { $rows[] = $r; }
        return $rows;
    }
}

?>
