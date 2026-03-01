<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน']);
    exit;
}

try {
    $columns = [];
    $stmtColumns = $pdo->query('SHOW COLUMNS FROM users');
    foreach ($stmtColumns->fetchAll() as $column) {
        if (isset($column['Field'])) {
            $columns[] = (string) $column['Field'];
        }
    }

    $user = null;
    $hash = '';
    $displayName = '';

    if (in_array('username', $columns, true) && in_array('password', $columns, true)) {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        $hash = (string) ($user['password'] ?? '');
        $displayName = (string) ($user['username'] ?? '');
    } elseif (in_array('student_id', $columns, true) && in_array('password_hash', $columns, true)) {
        $stmt = $pdo->prepare('SELECT id, student_id, full_name, password_hash, role FROM users WHERE student_id = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        $hash = (string) ($user['password_hash'] ?? '');
        $displayName = (string) ($user['full_name'] ?? ($user['student_id'] ?? ''));
    } else {
        throw new RuntimeException('Unsupported users schema');
    }

    if (!$user || $hash === '' || !password_verify($password, $hash)) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'] ?? null,
        'username' => $username,
        'name' => $displayName,
        'role' => $user['role'] ?? 'user',
    ];

    echo json_encode(['ok' => true, 'message' => 'เข้าสู่ระบบสำเร็จ']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'เกิดข้อผิดพลาดที่เซิร์ฟเวอร์']);
}
