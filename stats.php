<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/workflow.php';

$db = getDbConnection();
$totalPickups = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests');
$completedPickups = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE status = 'COLLECTED'");
$totalRecycled = dbFetchOne($db, 'SELECT COALESCE(SUM(weight_kg),0) AS total FROM recycling_records');
$wasteBreakdown = dbFetchAll(
    $db,
    'SELECT waste_type, SUM(weight_kg) AS total_kg FROM recycling_records GROUP BY waste_type ORDER BY total_kg DESC'
);

$breakdownTotal = 0.0;
foreach ($wasteBreakdown as $row) {
    $breakdownTotal += (float) $row['total_kg'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <title>Smart Waste System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="antialiased">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <div class="mb-8">
            <a href="landingpage.php" class="text-emerald-600 hover:text-emerald-700 font-semibold">← Back to Home</a>
        </div>
        <div class="mb-8">
            <h1 class="font-display text-4xl text-slate-900">Public Waste Statistics</h1>
            <p class="mt-2 text-slate-600">Live system metrics and recycling breakdown.</p>
        </div>
        <div class="grid gap-6 md:grid-cols-3">
            <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500 font-semibold">Total Pickups</p>
                <p class="mt-4 font-display text-4xl text-emerald-600"><?php echo (int) ($totalPickups['total'] ?? 0); ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500 font-semibold">Completed Pickups</p>
                <p class="mt-4 font-display text-4xl text-emerald-600"><?php echo (int) ($completedPickups['total'] ?? 0); ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500 font-semibold">Total Recycled (kg)</p>
                <p class="mt-4 font-display text-4xl text-emerald-600"><?php echo number_format((float) ($totalRecycled['total'] ?? 0), 1); ?></p>
            </div>
        </div>
        <div class="mt-8 rounded-2xl border border-emerald-200 bg-white p-8 shadow-sm">
            <h2 class="font-display text-2xl text-slate-900 mb-6">Recycling by Waste Type</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <?php if (!$wasteBreakdown): ?>
                    <div class="flex items-center justify-between p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                        <div>
                            <p class="text-sm text-slate-600 font-semibold">No data yet</p>
                            <p class="text-2xl font-display text-emerald-600 mt-2">0 kg</p>
                        </div>
                        <div class="text-right">
                            <div class="text-4xl font-bold text-emerald-500">0%</div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($wasteBreakdown as $row): ?>
                        <?php
                        $percent = $breakdownTotal > 0 ? round(((float) $row['total_kg'] / $breakdownTotal) * 100) : 0;
                        ?>
                        <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-slate-600 font-semibold"><?php echo htmlspecialchars($row['waste_type'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-2xl font-display text-emerald-600 mt-2"><?php echo number_format((float) $row['total_kg'], 1); ?> kg</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-4xl font-bold text-emerald-500"><?php echo (int) $percent; ?>%</div>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="h-3 overflow-hidden rounded-full bg-white">
                                    <div
                                        class="h-full rounded-full bg-emerald-500 transition-all"
                                        style="width: <?php echo max(4, min(100, (int) $percent)); ?>%;"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
