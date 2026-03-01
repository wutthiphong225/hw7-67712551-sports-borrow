<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/layout.php';

$user = requireAuth();
ensureSchema($pdo);

$statusOptions = ['available', 'borrowed', 'maintenance'];
$statusLabel = [
    'available' => 'พร้อมใช้งาน',
    'borrowed' => 'ถูกยืม',
    'maintenance' => 'ซ่อมบำรุง',
];

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!verifyCsrf($token)) {
        $message = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
        $messageType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'available');

            if ($name === '' || $category === '' || !in_array($status, $statusOptions, true)) {
                $message = 'กรุณากรอกข้อมูลให้ครบ';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare('INSERT INTO equipments (name, category, status) VALUES (:name, :category, :status)');
                $stmt->execute([':name' => $name, ':category' => $category, ':status' => $status]);
                $message = 'เพิ่มอุปกรณ์เรียบร้อยแล้ว';
            }
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $status = (string) ($_POST['status'] ?? '');

            if ($id <= 0 || $name === '' || $category === '' || !in_array($status, $statusOptions, true)) {
                $message = 'ข้อมูลสำหรับแก้ไขไม่ถูกต้อง';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare('UPDATE equipments SET name = :name, category = :category, status = :status WHERE id = :id');
                $stmt->execute([':id' => $id, ':name' => $name, ':category' => $category, ':status' => $status]);
                $message = 'แก้ไขข้อมูลเรียบร้อยแล้ว';
            }
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $message = 'รหัสอุปกรณ์ไม่ถูกต้อง';
                $messageType = 'error';
            } else {
                $pdo->prepare('DELETE FROM borrow_records WHERE equipment_id = :id')->execute([':id' => $id]);
                $pdo->prepare('DELETE FROM equipments WHERE id = :id')->execute([':id' => $id]);
                $message = 'ลบอุปกรณ์เรียบร้อยแล้ว';
            }
        }
    }
}

$equipments = $pdo->query('SELECT id, name, category, status, created_at FROM equipments ORDER BY id DESC')->fetchAll();

renderLayoutStart('จัดการอุปกรณ์กีฬา', 'equipments', $user);
?>
<div class="glass-card p-5">
    <div class="flex items-center justify-between gap-3">
        <h3 class="text-lg font-semibold">รายการอุปกรณ์กีฬา</h3>
        <button id="openAddModal" type="button" class="btn-primary">+ เพิ่มอุปกรณ์</button>
    </div>

    <?php if ($message !== ''): ?>
        <div class="mt-4 px-4 py-3 rounded-xl <?php echo $messageType === 'error' ? 'bg-rose-700/30 border border-rose-500/50 text-rose-200' : 'bg-emerald-700/30 border border-emerald-500/50 text-emerald-200'; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
</div>

<div class="glass-card p-5 mt-6">
    <div class="table-wrap">
        <table class="app-table">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่ออุปกรณ์</th>
                    <th>ประเภท</th>
                    <th>สถานะ</th>
                    <th>วันที่เพิ่ม</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$equipments): ?>
                <tr><td colspan="6" class="text-slate-400">ยังไม่มีข้อมูลอุปกรณ์</td></tr>
            <?php endif; ?>
            <?php foreach ($equipments as $item): ?>
                <tr>
                    <td><?php echo (int) $item['id']; ?></td>
                    <td><?php echo htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $item['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($statusLabel[(string) $item['status']] ?? (string) $item['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $item['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="edit-btn btn-primary"
                                data-id="<?php echo (int) $item['id']; ?>"
                                data-name="<?php echo htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-category="<?php echo htmlspecialchars((string) $item['category'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-status="<?php echo htmlspecialchars((string) $item['status'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                แก้ไข
                            </button>
                            <form method="post" onsubmit="return confirm('ยืนยันการลบอุปกรณ์นี้?')">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                                <button class="btn-danger" type="submit">ลบ</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="addEquipmentModal" class="fixed inset-0 z-50 hidden">
    <div id="addEquipmentBackdrop" class="absolute inset-0 bg-black/70"></div>
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="glass-card w-full max-w-2xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-lg font-semibold">เพิ่มอุปกรณ์</h4>
                <button id="closeAddModalTop" type="button" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
            </div>
            <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create">
                <div class="md:col-span-3">
                    <label class="block text-sm text-slate-300 mb-1">ชื่ออุปกรณ์</label>
                    <input type="text" name="name" required class="field">
                </div>
                <div>
                    <label class="block text-sm text-slate-300 mb-1">ประเภท</label>
                    <input type="text" name="category" required class="field">
                </div>
                <div>
                    <label class="block text-sm text-slate-300 mb-1">สถานะ</label>
                    <select name="status" class="field">
                        <?php foreach ($statusOptions as $status): ?>
                            <option value="<?php echo $status; ?>"><?php echo htmlspecialchars($statusLabel[$status], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full">บันทึก</button>
                </div>
            </form>
            <div class="mt-3 text-right">
                <button id="closeAddModalBottom" type="button" class="btn-danger">ยกเลิก</button>
            </div>
        </div>
    </div>
</div>

<div id="editEquipmentModal" class="fixed inset-0 z-50 hidden">
    <div id="editEquipmentBackdrop" class="absolute inset-0 bg-black/70"></div>
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="glass-card w-full max-w-2xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-lg font-semibold">แก้ไขอุปกรณ์</h4>
                <button id="closeEditModalTop" type="button" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
            </div>
            <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="editId" name="id">
                <div class="md:col-span-3">
                    <label class="block text-sm text-slate-300 mb-1">ชื่ออุปกรณ์</label>
                    <input id="editName" type="text" name="name" required class="field">
                </div>
                <div>
                    <label class="block text-sm text-slate-300 mb-1">ประเภท</label>
                    <input id="editCategory" type="text" name="category" required class="field">
                </div>
                <div>
                    <label class="block text-sm text-slate-300 mb-1">สถานะ</label>
                    <select id="editStatus" name="status" class="field">
                        <?php foreach ($statusOptions as $status): ?>
                            <option value="<?php echo $status; ?>"><?php echo htmlspecialchars($statusLabel[$status], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full">บันทึกการแก้ไข</button>
                </div>
            </form>
            <div class="mt-3 text-right">
                <button id="closeEditModalBottom" type="button" class="btn-danger">ยกเลิก</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const addModal = document.getElementById('addEquipmentModal');
        const editModal = document.getElementById('editEquipmentModal');
        const editBtns = document.querySelectorAll('.edit-btn');

        const openModal = (el) => el.classList.remove('hidden');
        const closeModal = (el) => el.classList.add('hidden');

        document.getElementById('openAddModal').addEventListener('click', () => openModal(addModal));
        document.getElementById('closeAddModalTop').addEventListener('click', () => closeModal(addModal));
        document.getElementById('closeAddModalBottom').addEventListener('click', () => closeModal(addModal));
        document.getElementById('addEquipmentBackdrop').addEventListener('click', () => closeModal(addModal));

        document.getElementById('closeEditModalTop').addEventListener('click', () => closeModal(editModal));
        document.getElementById('closeEditModalBottom').addEventListener('click', () => closeModal(editModal));
        document.getElementById('editEquipmentBackdrop').addEventListener('click', () => closeModal(editModal));

        const editId = document.getElementById('editId');
        const editName = document.getElementById('editName');
        const editCategory = document.getElementById('editCategory');
        const editStatus = document.getElementById('editStatus');

        editBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                editId.value = btn.dataset.id || '';
                editName.value = btn.dataset.name || '';
                editCategory.value = btn.dataset.category || '';
                editStatus.value = btn.dataset.status || 'available';
                openModal(editModal);
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeModal(addModal);
                closeModal(editModal);
            }
        });
    })();
</script>
<?php renderLayoutEnd(); ?>

