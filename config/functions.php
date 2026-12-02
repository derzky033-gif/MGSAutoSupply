<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /AutoSupply/pages/login.html');
        exit;
    }
}

function requireRole(array|string $roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles, true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
}

function getUserRole(): ?string {
    return $_SESSION['role'] ?? null;
}

function getUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function getUserName(): string {
    return $_SESSION['full_name'] ?? 'Guest';
}

function logActivity(PDO $pdo, string $action, string $details = ''): void {
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([getUserId(), $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

function generateInvoiceNumber(PDO $pdo): string {
    $prefix = 'MGS-' . date('Ymd') . '-';
    $stmt = $pdo->prepare("SELECT invoice_number FROM sales WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $next = $last ? ((int)substr($last, strlen($prefix)) + 1) : 1;
    return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
}

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}