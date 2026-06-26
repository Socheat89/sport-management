<?php

class SettingsController {
    public function index() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        // debug endpoint: return current exchange_rate and DB contents as JSON
        if (isset($_GET['debug_exchange']) && $_GET['debug_exchange'] == '1') {
            if (!class_exists('Setting') && file_exists(__DIR__ . '/../models/Setting.php')) {
                require_once __DIR__ . '/../models/Setting.php';
            }
            header('Content-Type: application/json');
            if (!class_exists('Setting')) {
                echo json_encode(['ok' => false, 'error' => 'Setting class not available']);
                exit;
            }
            $s = new Setting();
            // optionally attempt a test write: ?debug_exchange=1&try_write=1&val=4008
            $tryWrite = isset($_GET['try_write']) && $_GET['try_write'] == '1';
            $writeVal = $_GET['val'] ?? null;
            $writeResult = null;
            $writeErr = null;
            if ($tryWrite && $writeVal !== null) {
                $ok = $s->setValue('exchange_rate', $writeVal);
                $writeErr = $s->getLastError();
                $writeResult = ['ok' => $ok, 'last_error' => $writeErr, 'errno' => $s->getErrno(), 'affected_rows' => $s->getAffectedRows()];
            }
            $value = $s->getValue('exchange_rate');
            $all = $s->getAllKV();
            $err = $s->getLastError();
            $dbName = $s->getDatabaseName();
            $tables = $s->tableExists('app_kv');
            echo json_encode([
                'ok' => true,
                'db' => $dbName,
                'tables_like_app_kv' => $tables,
                'value' => $value,
                'all' => $all ?? [],
                'db_error' => $err,
                'write_attempt' => $writeResult
            ]);
            exit;
        }
        // handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // site name and admin email saved to session and DB
            if (isset($_POST['site_name'])) {
                $siteName = trim($_POST['site_name']);
                $_SESSION['site_name'] = $siteName;
                if (class_exists('Setting')) {
                    $s = new Setting();
                    $s->setValue('site_name', $siteName);
                }
            }
            if (isset($_POST['admin_email'])) {
                $adminEmail = trim($_POST['admin_email']);
                $_SESSION['admin_email'] = $adminEmail;
                if (class_exists('Setting')) {
                    $s = $s ?? new Setting();
                    $s->setValue('admin_email', $adminEmail);
                }
            }

            if (isset($_POST['language'])) {
                $language = trim($_POST['language']);
                $_SESSION['language'] = $language;
                if (class_exists('Setting')) {
                    $s = $s ?? new Setting();
                    $s->setValue('language', $language);
                }
            }

            // handle exchange rate
            if (!class_exists('Setting') && file_exists(__DIR__ . '/../models/Setting.php')) {
                require_once __DIR__ . '/../models/Setting.php';
            }
            if (class_exists('Setting') && isset($_POST['exchange_rate'])) {
                $s = new Setting();
                $rate = trim($_POST['exchange_rate']);
                // normalize to numeric value
                if ($rate === '' || !is_numeric($rate) || $rate <= 0) {
                    // ignore invalid values
                    $_SESSION['settings_save_status'] = ['exchange_saved' => false, 'reason' => 'invalid'];
                } else {
                    $rate = (int) $rate; // cast to integer
                    $ok = $s->setValue('exchange_rate', $rate);
                    // try to read back from DB for verification
                    $dbVal = $s->getValue('exchange_rate');
                    if ($ok) {
                        $_SESSION['exchange_rate'] = $rate;
                        $_SESSION['settings_save_status'] = ['exchange_saved' => true, 'db_value' => $dbVal];
                    } else {
                        $_SESSION['settings_save_status'] = ['exchange_saved' => false, 'db_value' => $dbVal ?? null, 'reason' => 'db_failed'];
                    }
                }
            }

            // handle table booking prices
            if (class_exists('Setting')) {
                $s = $s ?? new Setting();
                $exchangeRate = $s->getValue('exchange_rate') ?? 4000;
                $currency = $_POST['booking_currency'] ?? 'usd';
                $s->setValue('table_booking_currency', $currency);
                $bookingSaved = true;
                $bookingErrors = [];
                if (isset($_POST['table_booking_price_normal_per_hour'])) {
                    $price = trim($_POST['table_booking_price_normal_per_hour']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_booking_price_normal_per_hour', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_booking_price_normal_per_hour: ' . $s->getLastError();
                        }
                    }
                }
                if (isset($_POST['table_booking_price_weekend_per_hour'])) {
                    $price = trim($_POST['table_booking_price_weekend_per_hour']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_booking_price_weekend_per_hour', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_booking_price_weekend_per_hour: ' . $s->getLastError();
                        }
                    }
                }
                if (isset($_POST['table_booking_price_holiday_per_hour'])) {
                    $price = trim($_POST['table_booking_price_holiday_per_hour']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_booking_price_holiday_per_hour', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_booking_price_holiday_per_hour: ' . $s->getLastError();
                        }
                    }
                }

                // handle default table image
                if (isset($_POST['default_table_image'])) {
                    $imageUrl = trim($_POST['default_table_image']);
                    $ok = $s->setValue('default_table_image', $imageUrl);
                    if (!$ok) {
                        $bookingSaved = false;
                        $bookingErrors[] = 'default_table_image: ' . $s->getLastError();
                    }
                }

                // handle table names
                for ($i = 1; $i <= 20; $i++) {
                    $key = 'table_name_' . $i;
                    if (isset($_POST[$key])) {
                        $name = trim($_POST[$key]);
                        $ok = $s->setValue($key, $name);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = $key . ': ' . $s->getLastError();
                        }
                    }
                }

                // handle table type mappings
                $tableTypes = ['small', 'big_back', 'big_front'];
                foreach ($tableTypes as $type) {
                    $key = 'table_type_' . $type . '_numbers';
                    if (isset($_POST[$key])) {
                        $numbers = trim($_POST[$key]);
                        $ok = $s->setValue($key, $numbers);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = $key . ': ' . $s->getLastError();
                        }
                    }
                }

                $_SESSION['booking_save_status'] = ['saved' => $bookingSaved, 'errors' => $bookingErrors];
            }

            // handle table prices
            if (class_exists('Setting') && isset($_POST['tab']) && $_POST['tab'] == 'table_prices') {
                $s = $s ?? new Setting();
                $priceKeys = [
                    'table_price_small_normal_morning',
                    'table_price_small_normal_afternoon',
                    'table_price_small_normal_night',
                    'table_price_small_weekend_morning',
                    'table_price_small_weekend_afternoon',
                    'table_price_small_weekend_night',
                    'table_price_big_back_normal_morning',
                    'table_price_big_back_normal_afternoon',
                    'table_price_big_back_normal_night',
                    'table_price_big_back_weekend_morning',
                    'table_price_big_back_weekend_afternoon',
                    'table_price_big_back_weekend_night',
                    'table_price_big_front_normal_morning',
                    'table_price_big_front_normal_afternoon',
                    'table_price_big_front_normal_night',
                    'table_price_big_front_weekend_morning',
                    'table_price_big_front_weekend_afternoon',
                    'table_price_big_front_weekend_night',
                ];
                foreach ($priceKeys as $key) {
                    if (isset($_POST[$key])) {
                        $value = floatval($_POST[$key]);
                        $s->setValue($key, $value);
                    }
                }
                $_SESSION['table_prices_saved'] = true;
            }

            // handle logo upload
            if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['logo'];
                $tmp = $file['tmp_name'];
                $name = basename($file['name']);
                $mime = mime_content_type($tmp);
                $data = file_get_contents($tmp);
                // Resize if too large
                $data = $this->resizeImageIfNeeded($data, $mime, 500, 500, 500000); // max 500KB
                if (class_exists('Setting')) {
                    $s = $s ?? new Setting();
                    $s->saveLogo($name, $mime, $data);
                }
            }

            // handle QR code upload
            if (!empty($_FILES['payment_qr']) && $_FILES['payment_qr']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['payment_qr'];
                $tmp = $file['tmp_name'];
                $nameFile = basename($file['name']);
                $mime = mime_content_type($tmp);
                $data = file_get_contents($tmp);
                // Resize if too large
                $data = $this->resizeImageIfNeeded($data, $mime, 500, 500, 500000); // max 500KB
                $qrName = $_POST['qr_name'] ?? '';
                if (class_exists('Setting')) {
                    $s = $s ?? new Setting();
                    $s->saveQR($nameFile, $mime, $data, $qrName);
                }
            }

            // handle poster upload
            if (!empty($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['poster'];
                $tmp = $file['tmp_name'];
                $nameFile = basename($file['name']);
                $mime = mime_content_type($tmp);
                $data = file_get_contents($tmp);
                // Resize if too large
                $data = $this->resizeImageIfNeeded($data, $mime, 800, 600, 1000000); // max 1MB for posters
                $posterName = $_POST['poster_name'] ?? '';
                if (class_exists('Setting')) {
                    $s = $s ?? new Setting();
                    $s->savePoster($nameFile, $mime, $data, $posterName);
                }
            }

            // handle telegram settings
            if (class_exists('Setting') && isset($_POST['save_telegram'])) {
                $s = $s ?? new Setting();
                $telegramKeys = [
                    'telegram_bot_token',
                    'telegram_chat_id',
                    'telegram_topic_booking',
                    'telegram_topic_stock',
                    'telegram_topic_sale',
                    'telegram_topic_shift',
                    'telegram_template_booking',
                    'telegram_template_stock',
                    'telegram_template_sale',
                    'telegram_template_shift',
                    'telegram_template_payment',
                    'telegram_template_receipt'
                ];
                foreach ($telegramKeys as $key) {
                    if (isset($_POST[$key])) {
                        $s->setValue($key, trim($_POST[$key]));
                    }
                }
                $_SESSION['telegram_settings_saved'] = true;
            }

            // redirect to show saved message
            $tab = $_POST['tab'] ?? 'general';
            header('Location: ?action=settings&saved=1&tab=' . urlencode($tab));
            exit;
        }

        $users = [];
        if ($_SESSION['user']['role'] === 'super_admin' || in_array('users', $_SESSION['user']['sidebar_permissions'] ?? [])) {
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();
            $users = $userModel->getAll();
        }

        include __DIR__ . '/../views/settings.php';
    }

    public function update_qr_order() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['order']) && is_array($input['order'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                foreach ($input['order'] as $item) {
                    $s->updateQR($item['id'], null, null, null, null, $item['order']);
                }
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function update_qr() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id']) && isset($input['name'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->updateQR($input['id'], null, null, null, $input['name']);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function delete_qr() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->deleteQR($input['id']);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function replace_qr() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id']) && isset($input['data']) && isset($input['filename']) && isset($input['mime'])) {
            // Decode base64 data
            $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $input['data']));
            // Resize if needed
            $data = $this->resizeImageIfNeeded($data, $input['mime'], 500, 500, 500000);
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->updateQR($input['id'], $input['filename'], $input['mime'], $data);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function update_poster_order() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['order']) && is_array($input['order'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                foreach ($input['order'] as $item) {
                    $s->updatePoster($item['id'], null, null, null, null, $item['order']);
                }
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function update_poster() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id']) && isset($input['name'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->updatePoster($input['id'], null, null, null, $input['name']);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function delete_poster() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->deletePoster($input['id']);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function replace_poster() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['id']) && isset($input['data']) && isset($input['filename']) && isset($input['mime'])) {
            // Decode base64 data
            $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $input['data']));
            // Resize if needed
            $data = $this->resizeImageIfNeeded($data, $input['mime'], 800, 600, 1000000);
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->updatePoster($input['id'], $input['filename'], $input['mime'], $data);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function update_table_image_order() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['order']) && is_array($input['order'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                // Get current table names
                $currentNames = [];
                for ($i = 1; $i <= 20; $i++) {
                    $name = $s->getValue('table_name_' . $i);
                    if (!empty($name)) {
                        $currentNames[$i] = $name;
                    }
                }
                
                // Create new order array
                $newOrder = [];
                foreach ($input['order'] as $item) {
                    $number = $item['number'];
                    if (isset($currentNames[$number])) {
                        $newOrder[] = $currentNames[$number];
                    }
                }
                
                // Save in new order
                foreach ($newOrder as $index => $name) {
                    $newNumber = $index + 1;
                    $s->setValue('table_name_' . $newNumber, $name);
                }
                
                // Clear remaining slots
                for ($i = count($newOrder) + 1; $i <= 20; $i++) {
                    $s->setValue('table_name_' . $i, '');
                }
                
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    public function update_table_image() {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['number']) && isset($input['name'])) {
            if (class_exists('Setting')) {
                $s = new Setting();
                $res = $s->setValue('table_name_' . $input['number'], $input['name']);
                echo json_encode(['success' => $res]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Setting class not found']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
        }
        exit;
    }

    private function resizeImageIfNeeded($data, $mime, $maxWidth, $maxHeight, $maxSizeBytes) {
        if (strlen($data) <= $maxSizeBytes) {
            return $data; // No need to resize
        }
        // Create image from data
        $image = imagecreatefromstring($data);
        if (!$image) return $data; // Failed to create, return original

        $width = imagesx($image);
        $height = imagesy($image);

        // Calculate new size
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        if ($ratio > 1) $ratio = 1; // Don't enlarge
        $newWidth = (int)($width * $ratio);
        $newHeight = (int)($height * $ratio);

        // Create new image
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        // Preserve transparency for PNG
        if ($mime === 'image/png') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefill($newImage, 0, 0, $transparent);
        }
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Output to string
        ob_start();
        if ($mime === 'image/png') {
            imagepng($newImage);
        } elseif ($mime === 'image/jpeg') {
            imagejpeg($newImage, null, 85); // Quality 85
        } else {
            // Default to JPEG
            imagejpeg($newImage, null, 85);
        }
        $resizedData = ob_get_clean();

        imagedestroy($image);
        imagedestroy($newImage);

        return $resizedData;
    }
}
?>