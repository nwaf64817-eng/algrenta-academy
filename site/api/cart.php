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
$cartKeyIn = trim((string)($payload['cart_key'] ?? ''));
$size = mb_substr(trim((string)($payload['size'] ?? '')), 0, 60, 'UTF-8');
$color = mb_substr(trim((string)($payload['color'] ?? '')), 0, 60, 'UTF-8');
$quantity = max(1, min(99, (int)($payload['quantity'] ?? 1)));

start_app_session();
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    json_response(['ok' => true, 'count' => 0, 'subtotal' => 0, 'message' => 'تم تفريغ السلة.']);
}

if ($productId <= 0 && $cartKeyIn !== '' && isset($_SESSION['cart'][$cartKeyIn])) {
    $normExisting = cart_entry_normalize($cartKeyIn, $_SESSION['cart'][$cartKeyIn]);
    if ($normExisting) {
        $productId = $normExisting['product_id'];
    }
}

if ($productId <= 0) {
    json_response(['ok' => false, 'message' => 'معرف المنتج غير صالح.'], 422);
}

$stmt = db()->prepare('SELECT id, name, category, stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    json_response(['ok' => false, 'message' => 'المنتج غير متوفر حالياً.'], 404);
}

$stock = max(0, (int)$product['stock']);
$opts = product_options($product);
if ($size !== '' && !in_array($size, $opts['sizes'], true)) {
    $size = $opts['default_size'];
}
if ($color !== '' && !in_array($color, $opts['colors'], true)) {
    $color = $opts['default_color'];
}
$cartKey = ($cartKeyIn !== '')
    ? $cartKeyIn
    : (($size !== '' || $color !== '') ? ($productId . '|' . md5($size . '|' . $color)) : (string)$productId);

if ($action === 'add') {
    if ($stock <= 0) {
        json_response(['ok' => false, 'message' => 'هذا المنتج غير متوفر في المخزون حالياً.'], 422);
    }
    $existingQty = 0;
    if (isset($_SESSION['cart'][$cartKey])) {
        $exNorm = cart_entry_normalize($cartKey, $_SESSION['cart'][$cartKey]);
        $existingQty = $exNorm ? $exNorm['qty'] : 0;
    }
    $newQty = $existingQty + $quantity;
    $maxAllowed = min(99, $stock);
    $finalQty = min($maxAllowed, max(1, $newQty));
    if ($size !== '' || $color !== '') {
        $_SESSION['cart'][$cartKey] = [
            'product_id' => $productId,
            'qty' => $finalQty,
            'size' => $size,
            'color' => $color,
        ];
    } else {
        $_SESSION['cart'][$cartKey] = $finalQty;
    }
    $optSuffix = '';
    if ($size !== '' || $color !== '') {
        $optSuffix = ' (' . implode(' • ', array_filter([$size, $color])) . ')';
    }
    $message = $newQty > $maxAllowed
        ? 'تم ضبط الكمية على الحد الأقصى المتوفر في المخزون (' . $maxAllowed . ').'
        : ('تمت إضافة "' . $product['name'] . '"' . $optSuffix . ' إلى السلة.');
} elseif ($action === 'update') {
    $qty = (int)($payload['quantity'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['cart'][$cartKey]);
        $message = 'تم حذف المنتج من السلة.';
    } elseif ($stock <= 0) {
        unset($_SESSION['cart'][$cartKey]);
        json_response(['ok' => false, 'message' => 'هذا المنتج غير متوفر في المخزون حالياً.'], 422);
    } else {
        $maxAllowed = min(99, $stock);
        $finalQty = min($maxAllowed, $qty);
        $exNorm = isset($_SESSION['cart'][$cartKey]) ? cart_entry_normalize($cartKey, $_SESSION['cart'][$cartKey]) : null;
        if ($exNorm && ($exNorm['size'] !== '' || $exNorm['color'] !== '')) {
            $_SESSION['cart'][$cartKey] = [
                'product_id' => $productId,
                'qty' => $finalQty,
                'size' => $exNorm['size'],
                'color' => $exNorm['color'],
            ];
        } else {
            $_SESSION['cart'][$cartKey] = $finalQty;
        }
        $message = $qty > $maxAllowed ? 'تم ضبط الكمية حسب المتوفر في المخزون (' . $maxAllowed . ').' : 'تم تحديث الكمية.';
    }
} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$cartKey]);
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
