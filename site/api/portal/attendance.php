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

$pdo = db();
$check = $pdo->prepare('SELECT id, status FROM session_attendance WHERE id = ? AND user_id = ? LIMIT 1');
$check->execute([$attendanceId, (int)$user['id']]);
$row = $check->fetch();

if (!$row) {
    json_response(['ok' => false, 'message' => 'سجل الحصة غير موجود أو لا تملك صلاحية تعديله.'], 404);
}

if (in_array((string)$row['status'], ['confirmed', 'attended'], true)) {
    json_response(['ok' => true, 'already_confirmed' => true, 'message' => 'تم تأكيد حضورك لهذه الحصة مسبقاً.']);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE session_attendance SET status = ? WHERE id = ? AND user_id = ? AND status NOT IN (?, ?)');
    $stmt->execute(['confirmed', $attendanceId, (int)$user['id'], 'confirmed', 'attended']);

    if ($stmt->rowCount() <= 0) {
        $pdo->rollBack();
        json_response(['ok' => false, 'message' => 'تعذر تحديث سجل الحضور، لم يتم تغيير أي بيانات.'], 409);
    }

    $pdo->prepare('UPDATE player_profiles SET attended_sessions = LEAST(total_sessions, attended_sessions + 1) WHERE user_id = ?')
        ->execute([(int)$user['id']]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('Attendance confirm failed: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'حدث خطأ أثناء تأكيد الحضور، يرجى المحاولة لاحقاً.'], 500);
}

json_response(['ok' => true, 'updated' => true, 'message' => 'تم تأكيد حضورك للحصة بنجاح!']);
