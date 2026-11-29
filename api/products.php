<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$role = getUserRole();

if (!in_array($role, ['admin', 'inventory_manager', 'cashier'])) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list':
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $where = "WHERE p.is_active = 1";
        $params = [];

        if ($search) {
            $where .= " AND (p.name LIKE ? OR p.sku LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($category) {
            $where .= " AND p.category_id = ?";
            $params[] = $category;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        echo json_encode([
            'products' => $products,
            'total' => $total,
            'pages' => ceil($total / $limit),
            'current_page' => $page
        ]);
        break;

    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        echo json_encode($product ?: ['error' => 'Product not found']);
        break;

    case 'create':
        requireRole(['admin', 'inventory_manager']);

        $name = sanitize($_POST['name'] ?? '');
        $sku = sanitize($_POST['sku'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $cost_price = (float)($_POST['cost_price'] ?? 0);
        $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
        $reorder_level = (int)($_POST['reorder_level'] ?? 5);

        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = handleImageUpload($_FILES['image']);
            if (!$imagePath) {
                echo json_encode(['error' => 'Image upload failed']);
                exit;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO products (sku, name, description, category_id, price, cost_price, stock_quantity, reorder_level, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sku, $name, $description, $category_id, $price, $cost_price, $stock_quantity, $reorder_level, $imagePath]);

        logActivity($pdo, 'product_created', "Created product: $name (SKU: $sku)");
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        break;

    case 'update':
        requireRole(['admin', 'inventory_manager']);

        $id = (int)($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $sku = sanitize($_POST['sku'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $cost_price = (float)($_POST['cost_price'] ?? 0);
        $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
        $reorder_level = (int)($_POST['reorder_level'] ?? 5);

        $updateImage = '';
        $params = [$sku, $name, $description, $category_id, $price, $cost_price, $stock_quantity, $reorder_level];

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = handleImageUpload($_FILES['image']);
            if ($imagePath) {
                $updateImage = ', image_path = ?';
                $params[] = $imagePath;
            }
        }

        $params[] = $id;
        $stmt = $pdo->prepare("UPDATE products SET sku = ?, name = ?, description = ?, category_id = ?, price = ?, cost_price = ?, stock_quantity = ?, reorder_level = ? $updateImage WHERE id = ?");
        $stmt->execute($params);

        logActivity($pdo, 'product_updated', "Updated product ID: $id");
        echo json_encode(['success' => true]);
        break;

    case 'delete':
        requireRole('admin');

        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        logActivity($pdo, 'product_deleted', "Soft-deleted product ID: $id");
        echo json_encode(['success' => true]);
        break;

    case 'categories':
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY sort_order");
        echo json_encode($stmt->fetchAll());
        break;

    case 'create_category':
        requireRole(['admin', 'inventory_manager']);
        $name = sanitize($_POST['name'] ?? '');
        if (empty($name)) {
            echo json_encode(['error' => 'Category name is required']);
            exit;
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ? OR LOWER(name) = LOWER(?)");
        $check->execute([$slug, $name]);
        if ($check->fetch()) {
            echo json_encode(['error' => 'Category already exists']);
            exit;
        }

        $sortOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories")->fetchColumn();
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, icon, sort_order) VALUES (?, ?, 'fa-tag', ?)");
        $stmt->execute([$name, $slug, $sortOrder]);
        $newId = $pdo->lastInsertId();

        logActivity($pdo, 'category_created', "Created category: $name");
        echo json_encode(['success' => true, 'category' => ['id' => $newId, 'name' => $name, 'slug' => $slug]]);
        break;

    case 'next_sku':
        $categoryId = (int)($_GET['category_id'] ?? 1);
        $prefixes = [
            1 => 'OIL',
            2 => 'FUEL',
            3 => 'SPK',
            4 => 'BELT',
            5 => 'BRK',
            6 => 'ROT',
            7 => 'CAL',
            8 => 'BAT',
            9 => 'SEN',
            10 => 'FUS',
            11 => 'BLB',
            12 => 'SHK',
            13 => 'CTL'
        ];
        if (isset($prefixes[$categoryId])) {
            $prefix = $prefixes[$categoryId];
        } else {
            $catStmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
            $catStmt->execute([$categoryId]);
            $catName = $catStmt->fetchColumn() ?: 'PRD';
            $clean = preg_replace('/[^A-Za-z]/', '', $catName);
            $prefix = strtoupper(substr($clean ?: 'PRD', 0, 3));
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        $num = (int)$stmt->fetchColumn() + 1;

        do {
            $sku = $prefix . '-' . str_pad($num, 3, '0', STR_PAD_LEFT);
            $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
            $check->execute([$sku]);
            $exists = $check->fetch();
            if ($exists) {
                $num++;
            }
        } while ($exists);

        echo json_encode(['sku' => $sku]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}

function handleImageUpload($file) {
    $allowedTypes = ['image/jpeg', 'image/png'];
    if (!in_array($file['type'], $allowedTypes)) {
        return null;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('prod_') . '.' . $ext;
    $uploadDir = __DIR__ . '/../assets/img/products/';
    $targetPath = $uploadDir . $filename;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $finalPath = removeBackground($targetPath);
        return '/AutoSupply/assets/img/products/' . basename($finalPath);
    }

    return null;
}

function removeBackground($imagePath) {
    if (!extension_loaded('gd')) {
        return $imagePath;
    }

    $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));

    if ($ext === 'png') {
        $img = @imagecreatefrompng($imagePath);
    } elseif ($ext === 'jpg' || $ext === 'jpeg') {
        $img = @imagecreatefromjpeg($imagePath);
    } elseif ($ext === 'webp') {
        $img = @imagecreatefromwebp($imagePath);
    } elseif ($ext === 'gif') {
        $img = @imagecreatefromgif($imagePath);
    } else {
        return $imagePath;
    }

    if (!$img) return $imagePath;

    $width = imagesx($img);
    $height = imagesy($img);

    $newImg = imagecreatetruecolor($width, $height);
    imagealphablending($newImg, false);
    imagesavealpha($newImg, true);
    $transparent = imagecolorallocatealpha($newImg, 0, 0, 0, 127);
    imagefill($newImg, 0, 0, $transparent);

    $corners = [
        imagecolorat($img, 0, 0),
        imagecolorat($img, max(0, $width - 1), 0),
        imagecolorat($img, 0, max(0, $height - 1)),
        imagecolorat($img, max(0, $width - 1), max(0, $height - 1))
    ];
    $bgR = $bgG = $bgB = 0;
    foreach ($corners as $c) {
        $bgR += ($c >> 16) & 0xFF;
        $bgG += ($c >> 8) & 0xFF;
        $bgB += $c & 0xFF;
    }
    $bgR = (int)($bgR / 4);
    $bgG = (int)($bgG / 4);
    $bgB = (int)($bgB / 4);

    $tolerance = 60;

    for ($x = 0; $x < $width; $x++) {
        for ($y = 0; $y < $height; $y++) {
            $color = imagecolorat($img, $x, $y);
            $r = ($color >> 16) & 0xFF;
            $g = ($color >> 8) & 0xFF;
            $b = $color & 0xFF;
            $a = ($color >> 24) & 0x7F;

            if ($a === 127) continue;

            $diff = sqrt(pow($r - $bgR, 2) + pow($g - $bgG, 2) + pow($b - $bgB, 2));

            if ($diff > $tolerance) {
                $pixelColor = imagecolorallocatealpha($newImg, $r, $g, $b, $a);
                imagesetpixel($newImg, $x, $y, $pixelColor);
            }
        }
    }

    $pngPath = preg_replace('/\.(jpg|jpeg|webp|gif)$/i', '.png', $imagePath);
    imagepng($newImg, $pngPath, 9);

    imagedestroy($img);
    imagedestroy($newImg);

    if ($pngPath !== $imagePath && file_exists($imagePath)) {
        unlink($imagePath);
    }

    return $pngPath;
}
