<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/layout.php';

$user = requireAuth();
ensureSchema($pdo);

$totalEquipments = (int) $pdo->query('SELECT COUNT(*) FROM equipments')->fetchColumn();
$availableEquipments = (int) $pdo->query("SELECT COUNT(*) FROM equipments WHERE status = 'available'")->fetchColumn();
$borrowedEquipments = (int) $pdo->query("SELECT COUNT(*) FROM equipments WHERE status = 'borrowed'")->fetchColumn();
$activeBorrows = (int) $pdo->query('SELECT COUNT(*) FROM borrow_records WHERE returned_at IS NULL')->fetchColumn();

$recent = $pdo->query(
    'SELECT e.name, b.borrower_name, b.borrowed_at
     FROM borrow_records b
     JOIN equipments e ON e.id = b.equipment_id
     ORDER BY b.id DESC LIMIT 6'
)->fetchAll();

renderLayoutStart('แดชบอร์ด', 'dashboard', $user);
?>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="glass-card p-5">
        <p class="text-slate-400 text-sm">อุปกรณ์ทั้งหมด</p>
        <p class="text-3xl font-semibold mt-2"><?php echo $totalEquipments; ?></p>
    </div>
    <div class="glass-card p-5">
        <p class="text-slate-400 text-sm">พร้อมใช้งาน</p>
        <p class="text-3xl font-semibold mt-2 text-emerald-300"><?php echo $availableEquipments; ?></p>
    </div>
    <div class="glass-card p-5">
        <p class="text-slate-400 text-sm">กำลังถูกยืม</p>
        <p class="text-3xl font-semibold mt-2 text-amber-300"><?php echo $borrowedEquipments; ?></p>
    </div>
    <div class="glass-card p-5">
        <p class="text-slate-400 text-sm">รายการยืมค้าง</p>
        <p class="text-3xl font-semibold mt-2 text-cyan-300"><?php echo $activeBorrows; ?></p>
    </div>
</div>

<div class="mt-6 glass-card p-5">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-semibold">กิจกรรมล่าสุด</h3>
        <a href="/borrow.php" class="text-cyan-300 hover:text-cyan-200 text-sm">ไปหน้าจัดการยืม-คืน</a>
    </div>

    <?php if (!$recent): ?>
        <p class="text-slate-400">ยังไม่มีประวัติการยืม</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>อุปกรณ์</th>
                        <th>ผู้ยืม</th>
                        <th>เวลายืม</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['borrower_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['borrowed_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="mt-6 flex flex-wrap gap-3">
    <a class="btn-primary" href="/equipments.php">จัดการอุปกรณ์</a>
    <a class="btn-primary" href="/borrow.php">ทำรายการยืม-คืน</a>
    <a class="btn-primary" href="/reports.php">ดูรายงาน</a>
</div>
<?php renderLayoutEnd(); ?>

