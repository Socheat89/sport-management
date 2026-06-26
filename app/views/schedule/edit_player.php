<?php
?>
<div class="max-w-2xl mx-auto p-4">
  <h2 class="text-2xl font-semibold mb-4">Edit Player</h2>
  <form method="POST" action="?action=edit_player" class="space-y-4">
    <input type="hidden" name="id" value="<?= htmlspecialchars($player['id']) ?>">

    <div>
      <label class="block text-sm font-medium text-gray-700">Name</label>
      <input type="text" name="name" required value="<?= htmlspecialchars($player['name']) ?>" class="mt-1 block w-full border rounded px-3 py-2" />
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Minutes</label>
      <input type="number" name="minutes" min="0" required value="<?= htmlspecialchars($player['minutes']) ?>" class="mt-1 block w-full border rounded px-3 py-2" />
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Fee</label>
      <input type="number" name="fee" step="0.01" min="0" required value="<?= htmlspecialchars($player['fee']) ?>" class="mt-1 block w-full border rounded px-3 py-2" />
    </div>

    <div class="flex items-center space-x-3">
      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Save Player</button>
      <a href="?action=schedule" class="text-sm text-gray-600">Cancel</a>
    </div>
  </form>
</div>
