<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!is_admin()) {
    json_response(['ok' => false, 'message' => 'غير مصرح لك بهذا الإجراء.'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = (string)($payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'رمز التحقق غير صالح.'], 419);
}

$id = (int)($payload['id'] ?? 0);
$status = (string)($payload['status'] ?? 'confirmed');
$allowed = ['pending', 'confirmed', 'completed', 'cancelled'];
if ($id <= 0 || !in_array($status, $allowed, true)) {
    json_response(['ok' => false, 'message' => 'بيانات غير صالحة.'], 422);
}

$check = db()->prepare('SELECT id, status FROM trial_bookings WHERE id = ? LIMIT 1');
$check->execute([$id]);
$row = $check->fetch();
if (!$row) {
    json_response(['ok' => false, 'message' => 'طلب الحجز غير موجود.'], 404);
}

if ((string)$row['status'] === $status) {
    json_response(['ok' => true, 'status' => $status, 'unchanged' => true, 'message' => 'الحالة محدّثة مسبقاً.']);
}

$stmt = db()->prepare('UPDATE trial_bookings SET status = ? WHERE id = ?');
$stmt->execute([$status, $id]);

if ($stmt->rowCount() <= 0) {
    json_response(['ok' => false, 'message' => 'لم يتم تحديث أي سجل.'], 409);
}

json_response(['ok' => true, 'status' => $status, 'updated' => true, 'message' => 'تم تحديث حالة الحجز بنجاح.']);
