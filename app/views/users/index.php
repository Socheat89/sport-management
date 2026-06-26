<?php include __DIR__ . '/../header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">User Management</h1>
    <a href="?action=create_user" class="inline-block bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">Create New User</a>
</div>

<div class="bg-white p-6 rounded-lg shadow">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($users as $user): ?>
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['username']); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['role']); ?></td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['created_at']); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="?action=edit_user&id=<?php echo $user['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                    <form method="post" action="?action=toggle_user&id=<?php echo $user['id']; ?>" class="inline">
                        <button type="submit" class="text-yellow-600 hover:text-yellow-900 mr-3"><?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?></button>
                    </form>
                    <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                    <form method="post" action="?action=delete_user&id=<?php echo $user['id']; ?>" class="inline" onsubmit="return confirm('Delete this user?');">
                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../footer.php'; ?>