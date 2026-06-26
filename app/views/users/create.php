<?php include __DIR__ . '/../header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Create New User</h1>
    <a href="?action=users" class="inline-block bg-gray-600 text-white px-4 py-2 rounded-md">Back to Users</a>
</div>

<?php if (isset($_SESSION['create_user_error'])): ?>
    <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded">
        <?php echo htmlspecialchars($_SESSION['create_user_error']); ?>
    </div>
    <?php unset($_SESSION['create_user_error']); ?>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow max-w-md">
    <form action="?action=create_user" method="post">
        <div class="mb-4">
            <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
            <input type="text" id="username" name="username" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" id="password" name="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <div class="mb-4">
            <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
            <select id="role" name="role" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                <option value="pos">POS User</option>
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Sidebar Permissions</label>
            <div class="mt-2 space-y-2">
                <?php
                $allPages = ['dashboard', 'schedule', 'book_table', 'inventory', 'pos', 'sale', 'settings', 'users'];
                $pageLabels = [
                    'dashboard' => 'Dashboard',
                    'schedule' => 'Booking Sport',
                    'book_table' => 'Book Table (Mobile)',
                    'inventory' => 'Inventory',
                    'pos' => 'POS',
                    'sale' => 'Sale',
                    'settings' => 'Settings',
                    'users' => 'Users'
                ];
                foreach ($allPages as $page) {
                    $disabled = ($page === 'dashboard') ? 'disabled' : '';
                    echo '<label class="inline-flex items-center mr-4">';
                    echo '<input type="checkbox" name="permissions[]" value="' . $page . '" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" checked ' . $disabled . '>';
                    echo '<span class="ml-2">' . $pageLabels[$page] . '</span>';
                    echo '</label>';
                }
                ?>
            </div>
        </div>

        <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700">Create User</button>
    </form>
</div>

<?php include __DIR__ . '/../footer.php'; ?>