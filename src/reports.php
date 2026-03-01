<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/layout.php';

$user = requireAuth();
ensureSchema($pdo);

$total = (int) $pdo->query('SELECT COUNT(*) FROM equipments')->fetchColumn();
$available = (int) $pdo->query("SELECT COUNT(*) FROM equipments WHERE status = 'available'")->fetchColumn();
$borrowed = (int) $pdo->query("SELECT COUNT(*) FROM equipments WHERE status = 'borrowed'")->fetchColumn();
$maintenance = (int) $pdo->query("SELECT COUNT(*) FROM equipments WHERE status = 'maintenance'")->fetchColumn();

$topCategories = $pdo->query('SELECT category, COUNT(*) AS total FROM equipments GROUP BY category ORDER BY total DESC LIMIT 8')->fetchAll();
$activeBorrowers = $pdo->query(
    'SELECT borrower_name, COUNT(*) AS total
     FROM borrow_records
     WHERE returned_at IS NULL
     GROUP BY borrower_name
     ORDER BY total DESC LIMIT 8'
)->fetchAll();

renderLayoutStart('รายงานสรุป', 'reports', $user);
?>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="glass-card p-5"><p class="text-slate-400 text-sm">อุปกรณ์ทั้งหมด</p><p class="text-3xl font-semibold mt-2"><?php echo $total; ?></p></div>
    <div class="glass-card p-5"><p class="text-slate-400 text-sm">พร้อมใช้งาน</p><p class="text-3xl font-semibold mt-2 text-emerald-300"><?php echo $available; ?></p></div>
    <div class="glass-card p-5"><p class="text-slate-400 text-sm">ถูกยืมอยู่</p><p class="text-3xl font-semibold mt-2 text-amber-300"><?php echo $borrowed; ?></p></div>
    <div class="glass-card p-5"><p class="text-slate-400 text-sm">ซ่อมบำรุง</p><p class="text-3xl font-semibold mt-2 text-rose-300"><?php echo $maintenance; ?></p></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mt-6">
    <div class="glass-card p-5">
        <h3 class="text-lg font-semibold mb-4">หมวดหมู่ยอดนิยม</h3>
        <?php if (!$topCategories): ?>
            <p class="text-slate-400">ยังไม่มีข้อมูลหมวดหมู่</p>
        <?php else: ?>
            <ul class="space-y-2">
                <?php foreach ($topCategories as $row): ?>
                    <li class="flex items-center justify-between rounded-xl soft-border bg-slate-900/50 px-3 py-2">
                        <span><?php echo htmlspecialchars((string) $row['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="chip"><?php echo (int) $row['total']; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="glass-card p-5">
        <h3 class="text-lg font-semibold mb-4">ผู้ยืมที่ยังไม่คืน</h3>
        <?php if (!$activeBorrowers): ?>
            <p class="text-slate-400">ไม่มีผู้ยืมค้างคืน</p>
        <?php else: ?>
            <ul class="space-y-2">
                <?php foreach ($activeBorrowers as $row): ?>
                    <li class="flex items-center justify-between rounded-xl soft-border bg-slate-900/50 px-3 py-2">
                        <span><?php echo htmlspecialchars((string) $row['borrower_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="chip"><?php echo (int) $row['total']; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<?php renderLayoutEnd(); ?>

