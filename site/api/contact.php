<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
}

if (!verify_csrf()) {
    json_response(['ok' => false, 'message' => 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مرة أخرى.'], 419);
}

// Silent anti-spam honeypot check
if (trim((string)($_POST['website'] ?? '')) !== '') {
    json_response(['ok' => true, 'message' => 'تم استلام طلبك بنجاح!']);
}

$name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 140, 'UTF-8');
$email = mb_substr(trim((string)($_POST['email'] ?? '')), 0, 180, 'UTF-8');
$phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 35, 'UTF-8');
$playerAge = (int)($_POST['player_age'] ?? 0);
$sportName = mb_substr(trim((string)($_POST['sport_name'] ?? '')), 0, 60, 'UTF-8');
$preferredSlot = mb_substr(trim((string)($_POST['preferred_slot'] ?? '')), 0, 80, 'UTF-8');
$programId = (int)($_POST['program_id'] ?? 0) ?: null;
$branchId = (int)($_POST['branch_id'] ?? 0) ?: null;
$subject = mb_substr(trim((string)($_POST['subject'] ?? 'حجز حصة تجريبية مجانية')), 0, 170, 'UTF-8');
$rawMessage = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 1500, 'UTF-8');

if ($sportName !== '') {
    $subject = $sportName . ' — ' . $subject;
}
$metaParts = [];
if ($sportName !== '') {
    $metaParts[] = "الرياضة: {$sportName}";
}
if ($playerAge >= 3 && $playerAge <= 90) {
    $metaParts[] = "العمر: {$playerAge} سنة";
}
if ($preferredSlot !== '') {
    $metaParts[] = "الوقت المفضل: {$preferredSlot}";
}
$message = trim(implode(' | ', $metaParts) . ($rawMessage !== '' ? "\n" . $rawMessage : ''));

if ($name === '' || $phone === '') {
    json_response(['ok' => false, 'message' => 'يرجى إدخال الاسم الكامل ورقم الجوال.'], 422);
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'يرجى إدخال بريد إلكتروني صحيح.'], 422);
}

if ($subject === '') {
    $subject = 'حجز حصة تجريبية مجانية';
}

$user = current_user();
$userId = $user ? (int)$user['id'] : null;

$stmt = db()->prepare(
    'INSERT INTO trial_bookings (user_id, name, email, phone, program_id, branch_id, subject, message, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$userId, $name, $email, $phone, $programId, $branchId, $subject, $message, 'pending']);

json_response([
    'ok' => true,
    'id' => (int)db()->lastInsertId(),
    'message' => 'تم استلام طلبك بنجاح! سيتواصل معك منسق الأكاديمية خلال 24 ساعة.',
]);
