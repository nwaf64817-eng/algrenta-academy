<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/bootstrap.php';

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'يرجى تسجيل الدخول أولاً.'], 401);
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

$attendanceId = (int)($payload['id'] ?? 0);
if ($attendanceId <= 0) {
    json_response(['ok' => false, 'message' => 'معرف الحصة غير صالح.'], 422);
}

$stmt = db()->prepare('UPDATE session_attendance SET status = ? WHERE id = ? AND user_id = ?');
$stmt->execute(['confirmed', $attendanceId, (int)$user['id']]);

json_response(['ok' => true, 'message' => 'تم تأكيد حضورك للحصة بنجاح!']);
