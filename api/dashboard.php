<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'summary':
        requireRole('admin');

        $today = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(created_at) = CURDATE() AND status = 'completed'")->fetch();
        $month = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'completed'")->fetch();
        $totalProducts = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1")->fetchColumn();
        $lowStock = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity <= reorder_level AND is_active = 1")->fetchColumn();
        $todayTransactions = $pdo->query("SELECT COUNT(*) as total FROM sales WHERE DATE(created_at) = CURDATE() AND status = 'completed'")->fetchColumn();

        echo json_encode([
            'today_sales' => $today['total'],
            'month_sales' => $month['total'],
            'total_products' => $totalProducts,
            'low_stock' => $lowStock,
            'today_transactions' => $todayTransactions
        ]);
        break;

    case 'chart':
        requireRole('admin');

        $days = (int)($_GET['days'] ?? 7);
        $stmt = $pdo->prepare("SELECT DATE(created_at) as date, COALESCE(SUM(total_amount), 0) as total, COUNT(*) as transactions FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND status = 'completed' GROUP BY DATE(created_at) ORDER BY date");
        $stmt->execute([$days]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'top_products':
        requireRole('admin');

        $stmt = $pdo->query("SELECT p.name, SUM(si.quantity) as total_sold, SUM(si.total_price) as total_revenue FROM sale_items si JOIN products p ON si.product_id = p.id JOIN sales s ON si.sale_id = s.id WHERE s.status = 'completed' AND s.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY p.id ORDER BY total_sold DESC LIMIT 10");
        echo json_encode($stmt->fetchAll());
        break;

    case 'low_stock':
        $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.stock_quantity <= p.reorder_level AND p.is_active = 1 ORDER BY p.stock_quantity ASC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'recent_activity':
        requireRole('admin');

        $stmt = $pdo->query("SELECT a.*, u.full_name FROM activity_log a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 20");
        echo json_encode($stmt->fetchAll());
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
