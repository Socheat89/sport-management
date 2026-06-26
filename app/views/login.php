<?php
if (isset($_SESSION['user'])) {
    header('Location: ?action=dashboard');
    exit;
}

// Load logo from DB
$imgSrc = null;
if (!class_exists('Setting')) {
    if (file_exists(__DIR__ . '/../models/Setting.php')) {
        require_once __DIR__ . '/../models/Setting.php';
    }
}
if (class_exists('Setting')) {
    $settingModel = new Setting();
    $logo = $settingModel->getLogo();
    if ($logo && !empty($logo['data'])) {
        $imgSrc = 'data:' . ($logo['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo['data']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sport Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .login-card {
            animation: fadeInUp 0.6s ease-out;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .logo-container {
            transition: transform 0.3s ease;
        }
        .logo-container:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="login-card bg-white p-10 rounded-2xl shadow-2xl w-full max-w-md border border-gray-100">
        <div class="text-center mb-8">
            <div class="logo-container mb-6">
                <?php if ($imgSrc): ?>
                    <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="Logo" class="w-20 h-20 mx-auto rounded-xl shadow-lg object-cover">
                <?php else: ?>
                    <div class="w-20 h-20 mx-auto bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl shadow-lg flex items-center justify-center">
                        <i class="fas fa-futbol text-3xl text-white"></i>
                    </div>
                <?php endif; ?>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Welcome Back</h1>
            <p class="text-gray-600 text-sm">Sign in to your account</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm animate-pulse">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Invalid username or password
            </div>
        <?php endif; ?>

        <form action="?action=login" method="post" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-user mr-2 text-gray-400"></i>Username
                </label>
                <input type="text" id="username" name="username" required 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                       placeholder="Enter your username">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-lock mr-2 text-gray-400"></i>Password
                </label>
                <input type="password" id="password" name="password" required 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                       placeholder="Enter your password">
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-indigo-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200 font-medium shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                <i class="fas fa-sign-in-alt mr-2"></i>Sign In
            </button>
        </form>

        <div class="mt-8 text-center">
            <div class="text-xs text-gray-500 bg-gray-50 rounded-lg p-3">
                <i class="fas fa-info-circle mr-1"></i>
                Default: <strong>superadmin</strong> / <strong>admin123</strong>
            </div>
        </div>
    </div>
</body>
</html>