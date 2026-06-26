<?php include __DIR__ . '/../header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Edit Event</h1>
    <a href="?action=schedule" class="inline-block bg-gray-700 text-white px-4 py-2 rounded-md">Back to Schedules</a>
</div>

<div class="bg-white p-6 rounded-lg shadow max-w-xl">
    <form method="post" action="?action=edit_event" class="space-y-4">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($event['id']); ?>">
        <div>
            <label class="block text-sm font-medium text-gray-700">Event Name</label>
            <input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg" value="<?php echo htmlspecialchars($event['name']); ?>">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" name="date" required class="w-full px-3 py-2 border rounded-lg" value="<?php echo htmlspecialchars($event['date']); ?>">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Description</label>
            <textarea name="description" rows="4" class="w-full px-3 py-2 border rounded-lg"><?php echo htmlspecialchars($event['description']); ?></textarea>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md">Save Changes</button>
            <a href="?action=schedule" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../footer.php'; ?>