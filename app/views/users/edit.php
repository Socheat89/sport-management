<?php include __DIR__ . '/../header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Edit User</h1>
    <a href="?action=users" class="inline-block bg-gray-600 text-white px-4 py-2 rounded-md">Back to Users</a>
</div>

<div class="bg-white p-6 rounded-lg shadow max-w-md">
    <form action="?action=edit_user&id=<?php echo $user['id']; ?>" method="post">
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Username</label>
            <p class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($user['username']); ?></p>
        </div>

        <div class="mb-4">
            <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
            <select id="role" name="role" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                <option value="pos" <?php echo $user['role'] == 'pos' ? 'selected' : ''; ?>>POS User</option>
                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="super_admin" <?php echo $user['role'] == 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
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
                $userPerms = $user['sidebar_permissions'] ?? [];
                foreach ($allPages as $page) {
                    $checked = in_array($page, $userPerms) ? 'checked' : '';
                    $disabled = ($page === 'dashboard') ? 'disabled' : '';
                    echo '<label class="inline-flex items-center mr-4">';
                    echo '<input type="checkbox" name="permissions[]" value="' . $page . '" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" ' . $checked . ' ' . $disabled . '>';
                    echo '<span class="ml-2">' . $pageLabels[$page] . '</span>';
                    echo '</label>';
                }
                ?>
            </div>
        </div>

        <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700">Update User</button>
    </form>
</div>

<?php include __DIR__ . '/../footer.php'; ?>