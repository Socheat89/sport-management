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
            // site name and admin email saved to session for simplicity
            if (isset($_POST['site_name'])) {
                $_SESSION['site_name'] = trim($_POST['site_name']);
            }
            if (isset($_POST['admin_email'])) {
                $_SESSION['admin_email'] = trim($_POST['admin_email']);
            }

            if (isset($_POST['language'])) {
                $_SESSION['language'] = trim($_POST['language']);
            }

            if (isset($_POST['full_weight'])) {
                $_SESSION['full_weight'] = trim($_POST['full_weight']);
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

                // handle table size prices
                if (isset($_POST['table_size_small_price'])) {
                    $price = trim($_POST['table_size_small_price']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_size_small_price', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_size_small_price: ' . $s->getLastError();
                        }
                    }
                }
                if (isset($_POST['table_size_front_middle_price'])) {
                    $price = trim($_POST['table_size_front_middle_price']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_size_front_middle_price', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_size_front_middle_price: ' . $s->getLastError();
                        }
                    }
                }
                if (isset($_POST['table_size_large_back_price'])) {
                    $price = trim($_POST['table_size_large_back_price']);
                    if (is_numeric($price) && $price >= 0) {
                        if ($currency === 'riel') {
                            $price = $price / $exchangeRate;
                        }
                        $ok = $s->setValue('table_size_large_back_price', $price);
                        if (!$ok) {
                            $bookingSaved = false;
                            $bookingErrors[] = 'table_size_large_back_price: ' . $s->getLastError();
                        }
                    }
                }

                // handle detailed table size prices by day type
                $tableSizes = ['small', 'front_middle', 'large_back'];
                $dayTypes = ['normal', 'weekend', 'holiday'];
                foreach ($tableSizes as $size) {
                    foreach ($dayTypes as $day) {
                        $key = 'table_size_' . $size . '_price_' . $day;
                        if (isset($_POST[$key])) {
                            $price = trim($_POST[$key]);
                            if (is_numeric($price) && $price >= 0) {
                                if ($currency === 'riel') {
                                    $price = $price / $exchangeRate;
                                }
                                $ok = $s->setValue($key, $price);
                                if (!$ok) {
                                    $bookingSaved = false;
                                    $bookingErrors[] = $key . ': ' . $s->getLastError();
                                }
                            }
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

                $_SESSION['booking_save_status'] = ['saved' => $bookingSaved, 'errors' => $bookingErrors];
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