<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$pdo = db();

function requireAuth(): array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        header('Location: /');
        exit;
    }

    return $_SESSION['user'];
}

function ensureSchema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS equipments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(50) NOT NULL,
            status ENUM('available', 'borrowed', 'maintenance') DEFAULT 'available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )"
    );

    $columns = [];
    $stmt = $pdo->query('SHOW COLUMNS FROM equipments');
    foreach ($stmt->fetchAll() as $column) {
        if (isset($column['Field'])) {
            $columns[] = (string) $column['Field'];
        }
    }

    if (!in_array('category', $columns, true)) {
        $pdo->exec("ALTER TABLE equipments ADD COLUMN category VARCHAR(50) NOT NULL DEFAULT 'general' AFTER name");
    }
    if (!in_array('status', $columns, true)) {
        $pdo->exec(
            "ALTER TABLE equipments
             ADD COLUMN status ENUM('available', 'borrowed', 'maintenance') NOT NULL DEFAULT 'available' AFTER category"
        );
    }
    if (!in_array('created_at', $columns, true)) {
        $pdo->exec("ALTER TABLE equipments ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
    if (!in_array('updated_at', $columns, true)) {
        $pdo->exec(
            "ALTER TABLE equipments
             ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
        );
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS borrow_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            equipment_id INT NOT NULL,
            borrower_name VARCHAR(100) NOT NULL,
            borrowed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            returned_at TIMESTAMP NULL DEFAULT NULL,
            note VARCHAR(255) DEFAULT NULL
        )"
    );

    $borrowColumns = [];
    $borrowStmt = $pdo->query('SHOW COLUMNS FROM borrow_records');
    foreach ($borrowStmt->fetchAll() as $column) {
        if (isset($column['Field'])) {
            $borrowColumns[] = (string) $column['Field'];
        }
    }

    if (!in_array('equipment_id', $borrowColumns, true)) {
        $pdo->exec('ALTER TABLE borrow_records ADD COLUMN equipment_id INT NOT NULL AFTER id');
    }
    if (!in_array('borrower_name', $borrowColumns, true)) {
        $pdo->exec("ALTER TABLE borrow_records ADD COLUMN borrower_name VARCHAR(100) NOT NULL DEFAULT 'unknown' AFTER equipment_id");
    }
    if (!in_array('borrowed_at', $borrowColumns, true)) {
        $pdo->exec('ALTER TABLE borrow_records ADD COLUMN borrowed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
    }
    if (!in_array('returned_at', $borrowColumns, true)) {
        $pdo->exec('ALTER TABLE borrow_records ADD COLUMN returned_at TIMESTAMP NULL DEFAULT NULL');
    }
    if (!in_array('note', $borrowColumns, true)) {
        $pdo->exec('ALTER TABLE borrow_records ADD COLUMN note VARCHAR(255) DEFAULT NULL');
    }
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(string $token): bool
{
    return isset($_SESSION['csrf']) && is_string($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
