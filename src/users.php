<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/layout.php';

$user = requireAuth();
ensureSchema($pdo);

$users = [];
$columns = [];
$stmt = $pdo->query('SHOW COLUMNS FROM users');
foreach ($stmt->fetchAll() as $column) {
    if (isset($column['Field'])) {
        $columns[] = (string) $column['Field'];
    }
}

if (in_array('username', $columns, true)) {
    $users = $pdo->query('SELECT id, username AS account_name, role, created_at FROM users ORDER BY id DESC')->fetchAll();
} elseif (in_array('student_id', $columns, true)) {
    $users = $pdo->query('SELECT id, student_id AS account_name, role, created_at FROM users ORDER BY id DESC')->fetchAll();
}

renderLayoutStart('ผู้ใช้งานระบบ', 'users', $user);
?>
<div class="glass-card p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold">บัญชีผู้ใช้งาน</h3>
        <span class="chip">ทั้งหมด <?php echo count($users); ?> รายการ</span>
    </div>

    <div class="table-wrap">
        <table class="app-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ชื่อผู้ใช้</th>
                    <th>บทบาท</th>
                    <th>วันที่สร้าง</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="4" class="text-slate-400">ไม่พบข้อมูลผู้ใช้งาน</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $row): ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><?php echo htmlspecialchars((string) $row['account_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderLayoutEnd(); ?>

