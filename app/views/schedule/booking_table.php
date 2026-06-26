<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ការកក់តារាង - ការគ្រប់គ្រងកីឡា</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@100..700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Kantumruy Pro', sans-serif;
        }
        @media (max-width: 767px) {
            th, td {
                padding: 8px 4px;
                font-size: 12px;
            }
            th {
                font-size: 10px;
            }
            .bg-green-500, .bg-red-500 {
                font-size: 10px;
                padding: 4px 6px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../header.php'; ?>
    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">ការកក់តារាង</h1>
        <div class="bg-white shadow-md rounded-lg">
            <div class="p-4">
                <ul class="space-y-4">
                    <?php foreach ($tables as $table): ?>
                        <?php if ($table['status'] === 'booked' || !empty($table['booked_by'])): ?>
                            <li class="border rounded-lg p-4 bg-gray-50">
                                <div class="flex flex-wrap items-center justify-between">
                                    <div class="flex items-center mb-2 md:mb-0">
                                        <img src="https://i.ibb.co/ZRrTd8F2/image-2025-11-24-16-40-45.png" class="w-8 h-8 mr-3" alt="Table">
                                        <div>
                                            <div class="font-semibold text-lg"><?php echo htmlspecialchars($table['name']); ?></div>
                                            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($table['sport_type']); ?></div>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-4">
                                        <div class="text-sm">
                                            <span class="font-medium">ស្ថានភាព:</span>
                                            <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full 
                                                <?php echo $table['status'] === 'booked' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>">
                                                <?php echo $table['status'] === 'booked' ? 'បានកក់' : 'ទំនេរ'; ?>
                                            </span>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">កក់ដោយ:</span> <?php echo htmlspecialchars($table['booked_by'] ?? ''); ?>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">ទូរស័ព្ទ:</span> <?php echo htmlspecialchars($table['phone'] ?? ''); ?>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">កក់នៅ:</span> <?php echo htmlspecialchars($table['booked_at'] ?? ''); ?>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">កាលបរិច្ឆេទ:</span> <?php echo htmlspecialchars($table['booking_date'] ?? ''); ?>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">ម៉ោងចាប់ផ្តើម:</span> <?php echo htmlspecialchars($table['start_time'] ?? ''); ?>
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-medium">ម៉ោងបញ្ចប់:</span> <?php 
                                                if (!empty($table['start_time']) && !empty($table['duration_hours'])) {
                                                    $start = strtotime($table['start_time']);
                                                    $end = $start + ($table['duration_hours'] * 3600);
                                                    echo date('H:i', $end);
                                                } else {
                                                    echo '';
                                                }
                                            ?>
                                        </div>
                                        <div class="flex gap-2">
                                            <?php if ($table['status'] === 'booked'): ?>
                                                <form method="post" action="?action=start_booked_table" class="inline">
                                                    <input type="hidden" name="id" value="<?php echo $table['id']; ?>">
                                                    <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-1 px-3 rounded text-sm">ចាប់ផ្តើម</button>
                                                </form>
                                                <form method="post" action="?action=cancel_booking" class="inline">
                                                    <input type="hidden" name="id" value="<?php echo $table['id']; ?>">
                                                    <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-3 rounded text-sm">បោះបង់</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/../footer.php'; ?>
</body>
</html>