<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
api_guard();
$user = current_user();
if (!$user) json_out(['ok' => false, 'error' => 'Войдите в аккаунт.'], 401);
if (($wait = login_locked()) > 0) {
    json_out(['ok' => false, 'error' => 'Слишком много попыток. Повторите через ' . ceil($wait / 60) . ' мин.'], 429);
}
$action = post_str('action');
if (!in_array($action, ['password', 'delete'], true)) json_out(['ok' => false, 'error' => 'Неизвестное действие.'], 422);
$current = $_POST['current_password'] ?? '';
$hash = db_query('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
if (!is_string($current) || !password_verify($current, (string) $hash)) {
    login_failed();
    json_out(['ok' => false, 'errors' => ['current_password' => 'Текущий пароль указан неверно.']], 422);
}
if ($action === 'password') {
    $password = $_POST['new_password'] ?? '';
    $confirmation = $_POST['confirm_password'] ?? '';
    $errors = collect_errors([
        'new_password' => is_string($password) ? v_password($password) : MSG_PASSWORD,
        'confirm_password' => is_string($confirmation) && $confirmation === $password ? null : 'Пароли не совпадают.',
    ]);
    if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    db_query('UPDATE users SET password_hash = ? WHERE id = ?', [$newHash, $user['id']]);
    $_SESSION['account']['auth_version'] = hash('sha256', $newHash);
    session_regenerate_id(true);
    login_reset_fails();
    json_out(['ok' => true, 'message' => 'Пароль изменён. Другие сеансы завершены.', 'redirect' => 'cabinet.php?section=settings']);
}
if (post_str('confirm_delete') !== '1') {
    json_out(['ok' => false, 'errors' => ['confirm_delete' => 'Подтвердите удаление аккаунта и его данных.']], 422);
}
// Внешние ключи каскадно удаляют профиль, изображения, работы, услуги и связанные записи.
db_query('DELETE FROM users WHERE id = ?', [$user['id']]);
logout_user();
json_out(['ok' => true, 'redirect' => 'index.php']);
