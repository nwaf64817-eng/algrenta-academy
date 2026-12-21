<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $details = cart_details();
    json_response([
        'ok' => true,
        'count' => $details['count'],
        'subtotal' => $details['subtotal'],
        'items' => $details['items'],
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = (string)($payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'انتهت صلاحية الجلسة، حدّث الصفحة وحاول مجدداً.'], 419);
}

$action = (string)($payload['action'] ?? 'add');
$productId = (int)($payload['product_id'] ?? 0);
$quantity = max(1, min(99, (int)($payload['quantity'] ?? 1)));

start_app_session();
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    json_response(['ok' => true, 'count' => 0, 'subtotal' => 0, 'message' => 'تم تفريغ السلة.']);
}

if ($productId <= 0) {
    json_response(['ok' => false, 'message' => 'معرف المنتج غير صالح.'], 422);
}

$stmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    json_response(['ok' => false, 'message' => 'المنتج غير متوفر حالياً.'], 404);
}

if ($action === 'add') {
    $newQty = (int)($_SESSION['cart'][$productId] ?? 0) + $quantity;
    $_SESSION['cart'][$productId] = min(99, max(1, $newQty));
    $message = 'تمت إضافة "' . $product['name'] . '" إلى السلة.';
} elseif ($action === 'update') {
    $qty = (int)($payload['quantity'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
        $message = 'تم حذف المنتج من السلة.';
    } else {
        $_SESSION['cart'][$productId] = min(99, $qty);
        $message = 'تم تحديث الكمية.';
    }
} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);
    $message = 'تم حذف المنتج من السلة.';
} else {
    json_response(['ok' => false, 'message' => 'إجراء غير معروف.'], 400);
}

$details = cart_details();
json_response([
    'ok' => true,
    'message' => $message,
    'count' => $details['count'],
    'subtotal' => $details['subtotal'],
]);
