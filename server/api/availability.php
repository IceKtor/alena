<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
api_guard();
if (!is_role(ROLE_PHOTOGRAPHER)) {
    json_out(['ok' => false, 'error' => 'Календарём управляет фотограф.'], 403);
}
$date = post_str('date');
$action = post_str('action');
if (v_date($date) || $date > (new DateTimeImmutable('today'))->modify('+1 year')->format('Y-m-d')
    || !in_array($action, ['busy', 'free'], true)) {
    json_out(['ok' => false, 'error' => 'Выберите дату в течение ближайшего года.'], 422);
}
$id = (int) current_user()['id'];
$pdo = db();
$pdo->beginTransaction();
try {
    // Тот же замок используется при отправке заявки: проверка не устаревает до INSERT.
    db_query('SELECT user_id FROM photographer_profiles WHERE user_id = ? FOR UPDATE', [$id]);
    if ($action === 'busy') {
        db_query('INSERT IGNORE INTO booked_dates (photographer_id, booked_on) VALUES (?, ?)', [$id, $date]);
    } else {
        db_query('DELETE FROM booked_dates WHERE photographer_id = ? AND booked_on = ?', [$id, $date]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
json_out(['ok' => true, 'redirect' => 'cabinet.php?section=profile&calendar=' . substr($date, 0, 7) . '#availability']);
