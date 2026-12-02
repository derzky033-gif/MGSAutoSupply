<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

requireRole(['admin', 'cashier']);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create':
        $itemsJson = $_POST['items'] ?? '[]';
        $items = json_decode($itemsJson, true);
        $discountPercent = max(0, min(100, (float)($_POST['discount_percent'] ?? 0)));
        $paymentMethod = 'cash';
        $amountPaid = (float)($_POST['amount_paid'] ?? 0);

        if (empty($items) || !is_array($items)) {
            echo json_encode(['error' => 'Cart is empty']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $subtotal = 0;
            $verifiedItems = [];

            foreach ($items as $item) {
                $productId = (int)($item['product_id'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 0);

                if ($productId <= 0 || $quantity <= 0) {
                    throw new Exception('Invalid item quantity');
                }

                $stmt = $pdo->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ? AND is_active = 1 FOR UPDATE");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();

                if (!$product) {
                    throw new Exception('Product not found');
                }

                if ($product['stock_quantity'] < $quantity) {
                    throw new Exception('Insufficient stock for ' . $product['name']);
                }

                $lineTotal = (float)$product['price'] * $quantity;
                $subtotal += $lineTotal;

                $verifiedItems[] = [
                    'product_id' => $product['id'],
                    'quantity' => $quantity,
                    'unit_price' => (float)$product['price'],
                    'total_price' => $lineTotal
                ];
            }

            $discountAmount = $subtotal * ($discountPercent / 100);
            $totalAmount = $subtotal - $discountAmount;

            if ($amountPaid < $totalAmount) {
                throw new Exception('Insufficient payment amount');
            }

            $changeAmount = max(0, $amountPaid - $totalAmount);
            $invoiceNumber = generateInvoiceNumber($pdo);

            $saleStmt = $pdo->prepare("INSERT INTO sales (invoice_number, user_id, subtotal, discount_percent, discount_amount, tax_amount, total_amount, amount_paid, change_amount, payment_method, status) VALUES (?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, 'completed')");
            $saleStmt->execute([
                $invoiceNumber,
                getUserId(),
                $subtotal,
                $discountPercent,
                $discountAmount,
                $totalAmount,
                $amountPaid,
                $changeAmount,
                $paymentMethod
            ]);

            $saleId = $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

            foreach ($verifiedItems as $vItem) {
                $itemStmt->execute([
                    $saleId,
                    $vItem['product_id'],
                    $vItem['quantity'],
                    $vItem['unit_price'],
                    $vItem['total_price']
                ]);
                $stockStmt->execute([$vItem['quantity'], $vItem['product_id']]);
            }

            logActivity($pdo, 'sale_completed', "Completed sale $invoiceNumber (Total: $totalAmount)");
            $pdo->commit();

            echo json_encode([
                'success' => true,
                'sale_id' => $saleId,
                'invoice_number' => $invoiceNumber,
                'total_amount' => $totalAmount,
                'change_amount' => $changeAmount
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'list':
        $stmt = $pdo->query("SELECT s.*, u.full_name as cashier_name FROM sales s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 50");
        echo json_encode($stmt->fetchAll());
        break;

    case 'items':
        $saleId = (int)($_GET['id'] ?? 0);

        $saleStmt = $pdo->prepare("SELECT s.*, u.full_name AS cashier_name FROM sales s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
        $saleStmt->execute([$saleId]);
        $sale = $saleStmt->fetch();

        if (!$sale) {
            echo json_encode(['error' => 'Sale not found']);
            break;
        }

        $itemsStmt = $pdo->prepare("SELECT si.quantity, si.unit_price, si.total_price, p.name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?");
        $itemsStmt->execute([$saleId]);
        $sale['items'] = $itemsStmt->fetchAll();

        echo json_encode($sale);
        break;

    case 'delete':
        requireRole('admin');
        $saleId = (int)($_POST['id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $invStmt = $pdo->prepare("SELECT invoice_number FROM sales WHERE id = ? FOR UPDATE");
            $invStmt->execute([$saleId]);
            $invoice = $invStmt->fetchColumn();

            if (!$invoice) {
                throw new Exception('Sale not found');
            }

            $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
            $itemsStmt->execute([$saleId]);
            $restockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
            foreach ($itemsStmt->fetchAll() as $row) {
                $restockStmt->execute([$row['quantity'], $row['product_id']]);
            }

            $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?")->execute([$saleId]);
            $pdo->prepare("DELETE FROM sales WHERE id = ?")->execute([$saleId]);

            logActivity($pdo, 'sale_deleted', "Deleted sale $invoice");
            $pdo->commit();

            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}