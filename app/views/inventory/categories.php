<?php include __DIR__ . '/../header.php'; ?>

<style>
.main-content .container {
    max-width: none;
    padding: 1rem;
}
.main-content {
    margin-left: 18rem; /* w-72 is 18rem */
}
</style>

<div class="flex items-center justify-between mb-8">
    <h1 class="text-4xl font-bold text-gray-900"><?php echo __('Categories'); ?></h1>
    <div class="flex gap-4">
        <button onclick="toggleCategorySidebar()" class="inline-block bg-gradient-to-r from-green-500 to-green-600 text-white px-6 py-3 rounded-lg hover:from-green-600 hover:to-green-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Add New Category'); ?></button>
        <a href="?action=inventory" class="inline-block bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-3 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Back to Inventory'); ?></a>
    </div>
</div>

<div class="bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
    <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Existing Categories'); ?></h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('ID'); ?></th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Name'); ?></th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Description'); ?></th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Actions'); ?></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($categories as $category): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $category['id']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($category['name']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($category['description']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="?action=edit_category&id=<?php echo $category['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-4"><?php echo __('Edit'); ?></a>
                            <a href="?action=delete_category&id=<?php echo $category['id']; ?>" onclick="return confirm('<?php echo __('Are you sure?'); ?>')" class="text-red-600 hover:text-red-900"><?php echo __('Delete'); ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<aside id="add-category-sidebar" class="fixed top-0 right-0 h-screen w-80 bg-white text-gray-800 flex flex-col shadow-lg z-40 transform translate-x-full transition-transform">
    <div class="px-6 py-4 border-b">
        <button class="absolute right-3 top-3 text-gray-600" onclick="toggleCategorySidebar()">&times;</button>
        <h2 class="text-lg font-semibold"><?php echo __('Add New Category'); ?></h2>
    </div>
    <div class="p-4 overflow-y-auto">
        <form action="?action=add_category" method="post">
            <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Category Name'); ?></label>
            <input class="w-full px-3 py-2 border rounded-lg mb-3" type="text" name="name" placeholder="<?php echo __('Name'); ?>" required>
            <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Description'); ?></label>
            <textarea class="w-full px-3 py-2 border rounded-lg mb-3" name="description" rows="3" placeholder="<?php echo __('Description'); ?>"></textarea>
            <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md"><?php echo __('Add Category'); ?></button>
        </form>
    </div>
</aside>

<script>
function toggleCategorySidebar() {
    const sidebar = document.getElementById('add-category-sidebar');
    if (!sidebar) return;
    if (sidebar.classList.contains('translate-x-full')) {
        sidebar.classList.replace('translate-x-full', 'translate-x-0');
    } else {
        sidebar.classList.replace('translate-x-0', 'translate-x-full');
    }
}
</script>

<?php include __DIR__ . '/../footer.php'; ?>