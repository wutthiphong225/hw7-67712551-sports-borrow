<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/layout.php';

$user = requireAuth();
ensureSchema($pdo);

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!verifyCsrf($token)) {
        $message = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
        $messageType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'borrow');

        if ($action === 'borrow') {
            $equipmentId = (int) ($_POST['equipment_id'] ?? 0);
            $borrowerName = trim((string) ($_POST['borrower_name'] ?? ''));
            $note = trim((string) ($_POST['note'] ?? ''));

            if ($equipmentId <= 0 || $borrowerName === '') {
                $message = 'กรุณาเลือกอุปกรณ์และกรอกชื่อผู้ยืม';
                $messageType = 'error';
            } else {
                $equipment = $pdo->prepare('SELECT id, status FROM equipments WHERE id = :id LIMIT 1');
                $equipment->execute([':id' => $equipmentId]);
                $row = $equipment->fetch();

                if (!$row || $row['status'] !== 'available') {
                    $message = 'อุปกรณ์นี้ไม่พร้อมให้ยืม';
                    $messageType = 'error';
                } else {
                    $pdo->prepare('INSERT INTO borrow_records (equipment_id, borrower_name, note) VALUES (:equipment_id, :borrower_name, :note)')
                        ->execute([
                            ':equipment_id' => $equipmentId,
                            ':borrower_name' => $borrowerName,
                            ':note' => $note === '' ? null : $note,
                        ]);
                    $pdo->prepare("UPDATE equipments SET status = 'borrowed' WHERE id = :id")->execute([':id' => $equipmentId]);
                    $message = 'บันทึกรายการยืมเรียบร้อย';
                }
            }
        }

        if ($action === 'return') {
            $recordId = (int) ($_POST['record_id'] ?? 0);
            if ($recordId <= 0) {
                $message = 'ไม่พบรายการยืม';
                $messageType = 'error';
            } else {
                $record = $pdo->prepare('SELECT id, equipment_id, returned_at FROM borrow_records WHERE id = :id LIMIT 1');
                $record->execute([':id' => $recordId]);
                $found = $record->fetch();

                if (!$found || $found['returned_at'] !== null) {
                    $message = 'รายการนี้ถูกคืนแล้วหรือไม่พบข้อมูล';
                    $messageType = 'error';
                } else {
                    $pdo->prepare('UPDATE borrow_records SET returned_at = NOW() WHERE id = :id')->execute([':id' => $recordId]);
                    $pdo->prepare("UPDATE equipments SET status = 'available' WHERE id = :id")->execute([':id' => (int) $found['equipment_id']]);
                    $message = 'คืนอุปกรณ์เรียบร้อย';
                }
            }
        }
    }
}

$availableEquipments = $pdo->query("SELECT id, name, category FROM equipments WHERE status = 'available' ORDER BY name")->fetchAll();
$records = $pdo->query(
    'SELECT b.id, e.name AS equipment_name, b.borrower_name, b.borrowed_at, b.returned_at, b.note
     FROM borrow_records b
     JOIN equipments e ON e.id = b.equipment_id
     ORDER BY b.id DESC'
)->fetchAll();

renderLayoutStart('ระบบยืม-คืนอุปกรณ์', 'borrow', $user);
?>
<div class="glass-card p-5">
    <h3 class="text-lg font-semibold mb-4">สร้างรายการยืม</h3>

    <?php if ($message !== ''): ?>
        <div class="mb-4 px-4 py-3 rounded-xl <?php echo $messageType === 'error' ? 'bg-rose-700/30 border border-rose-500/50 text-rose-200' : 'bg-emerald-700/30 border border-emerald-500/50 text-emerald-200'; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="post" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="borrow">

        <select name="equipment_id" required class="field">
            <option value="">เลือกอุปกรณ์</option>
            <?php foreach ($availableEquipments as $equipment): ?>
                <option value="<?php echo (int) $equipment['id']; ?>">
                    <?php echo htmlspecialchars($equipment['name'] . ' (' . $equipment['category'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="borrower_name" required placeholder="ชื่อผู้ยืม" class="field">
        <input type="text" name="note" placeholder="หมายเหตุ (ถ้ามี)" class="field">
        <button type="submit" class="btn-primary">ยืนยันการยืม</button>
    </form>
</div>

<div class="glass-card p-5 mt-6">
    <h3 class="text-lg font-semibold mb-4">ประวัติการยืม</h3>
    <div class="table-wrap">
        <table class="app-table">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>อุปกรณ์</th>
                    <th>ผู้ยืม</th>
                    <th>เวลายืม</th>
                    <th>เวลาคืน</th>
                    <th>การจัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$records): ?>
                <tr><td colspan="6" class="text-slate-400">ยังไม่มีข้อมูล</td></tr>
            <?php endif; ?>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?php echo (int) $record['id']; ?></td>
                    <td><?php echo htmlspecialchars((string) $record['equipment_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $record['borrower_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $record['borrowed_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($record['returned_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if ($record['returned_at'] === null): ?>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="return">
                                <input type="hidden" name="record_id" value="<?php echo (int) $record['id']; ?>">
                                <button type="submit" class="btn-primary">คืนอุปกรณ์</button>
                            </form>
                        <?php else: ?>
                            <span class="chip">คืนแล้ว</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderLayoutEnd(); ?>

