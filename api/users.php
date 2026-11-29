<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

requireRole('admin');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list':
        $stmt = $pdo->query("SELECT u.id, u.username, u.full_name, u.email, u.is_active, u.last_login, u.created_at, r.role_name FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.created_at DESC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT u.id, u.username, u.full_name, u.email, u.role_id, u.is_active, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch() ?: ['error' => 'User not found']);
        break;

    case 'create':
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 2);

        if (empty($username) || empty($password) || empty($full_name)) {
            echo json_encode(['error' => 'Required fields missing']);
            exit;
        }

        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            echo json_encode(['error' => 'Username already exists']);
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $full_name, $email, $role_id]);

        logActivity($pdo, 'user_created', "Created user: $username");
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 2);
        $is_active = (int)($_POST['is_active'] ?? 1);

        $params = [$full_name, $email, $role_id, $is_active];
        $passwordUpdate = '';

        if (!empty($_POST['password'])) {
            $passwordUpdate = ', password = ?';
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }

        $params[] = $id;
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role_id = ?, is_active = ? $passwordUpdate WHERE id = ?");
        $stmt->execute($params);

        logActivity($pdo, 'user_updated', "Updated user ID: $id");
        echo json_encode(['success' => true]);
        break;

    case 'roles':
        $stmt = $pdo->query("SELECT * FROM roles ORDER BY id");
        echo json_encode($stmt->fetchAll());
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
