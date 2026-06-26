<?php
require_once __DIR__ . '/../models/User.php';

class UserController {
    public function index() {
        if ($_SESSION['user']['role'] !== 'super_admin' && $_SESSION['user']['role'] !== 'admin') {
            header('Location: ?action=dashboard');
            exit;
        }

        $userModel = new User();
        $users = $userModel->getAll();
        include __DIR__ . '/../views/users/index.php';
    }

    public function create() {
        if ($_SESSION['user']['role'] !== 'super_admin' && $_SESSION['user']['role'] !== 'admin') {
            header('Location: ?action=dashboard');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'pos';
            $permissions = $_POST['permissions'] ?? [];
            $permissions[] = 'dashboard'; // always include dashboard
            $permissions = array_unique($permissions);

            if (!empty($username) && !empty($password)) {
                $userModel = new User();
                if ($userModel->create($username, $password, $role, $permissions)) {
                    header('Location: ?action=users');
                    exit;
                } else {
                    $_SESSION['create_user_error'] = 'Failed to create user. Username may already exist.';
                }
            } else {
                $_SESSION['create_user_error'] = 'Username and password are required.';
            }
        }

        include __DIR__ . '/../views/users/create.php';
    }

    public function edit() {
        if ($_SESSION['user']['role'] !== 'super_admin') {
            header('Location: ?action=dashboard');
            exit;
        }

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ?action=users');
            exit;
        }

        $userModel = new User();
        $user = $userModel->getById($id);
        if (!$user) {
            header('Location: ?action=users');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $role = $_POST['role'] ?? 'pos';
            $permissions = $_POST['permissions'] ?? [];
            $permissions[] = 'dashboard'; // always include dashboard
            $permissions = array_unique($permissions);
            $userModel->updateRole($id, $role);
            $userModel->updatePermissions($id, $permissions);
            header('Location: ?action=users');
            exit;
        }

        include __DIR__ . '/../views/users/edit.php';
    }

    public function toggle() {
        if ($_SESSION['user']['role'] !== 'super_admin') {
            header('Location: ?action=dashboard');
            exit;
        }

        $id = $_GET['id'] ?? null;
        if ($id) {
            $userModel = new User();
            $userModel->toggleActive($id);
        }
        header('Location: ?action=users');
        exit;
    }

    public function delete() {
        if ($_SESSION['user']['role'] !== 'super_admin') {
            header('Location: ?action=dashboard');
            exit;
        }

        $id = $_GET['id'] ?? null;
        if ($id) {
            $userModel = new User();
            $userModel->delete($id);
        }
        header('Location: ?action=users');
        exit;
    }
}
?>