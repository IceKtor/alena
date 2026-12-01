<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
api_guard();
if (!is_role(ROLE_CLIENT)) {
    json_out(['ok' => false, 'error' => 'Для отзыва войдите как заказчик.'], 403);
}
$pid = filter_var(post_str('photographer_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$pid || !photographer_by_id($pid)) {
    json_out(['ok' => false, 'error' => 'Фотограф не найден.'], 404);
}
$author = (int) current_user()['id'];
if (post_str('action') === 'delete') {
    db_query('DELETE FROM reviews WHERE photographer_id = ? AND author_id = ?', [$pid, $author]);
} else {
    $body = post_str('body');
    $rating = filter_var(post_str('rating'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $errors = collect_errors([
        'rating' => $rating === false ? 'Выберите оценку от 1 до 5.' : null,
        'body' => mb_strlen($body) < 10 || mb_strlen($body) > 1000 ? 'Напишите от 10 до 1000 символов.' : null,
    ]);
    if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);
    db_query('INSERT INTO reviews (photographer_id, author_id, rating, body) VALUES (?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE rating = VALUES(rating), body = VALUES(body), updated_at = CURRENT_TIMESTAMP',
        [$pid, $author, $rating, $body]);
}
json_out(['ok' => true, 'redirect' => 'photographer.php?id=' . $pid . '#reviews']);
