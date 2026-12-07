<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
api_guard();
if (!is_role(ROLE_PHOTOGRAPHER)) json_out(['ok' => false, 'error' => 'Доступно только фотографу.'], 403);
$id = filter_var(post_str('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$owner = (int) current_user()['id'];
if (!$id || !db_query('SELECT 1 FROM works WHERE id = ? AND photographer_id = ?', [$id, $owner])->fetchColumn()) {
    json_out(['ok' => false, 'error' => 'Работа не найдена.'], 404);
}
if (post_str('action') === 'delete') {
    if (post_str('confirm_delete') !== '1') json_out(['ok' => false, 'error' => 'Подтвердите удаление работы.'], 422);
    db_query('DELETE FROM works WHERE id = ? AND photographer_id = ?', [$id, $owner]);
    json_out(['ok' => true, 'redirect' => 'cabinet.php']);
}
if (post_str('action') !== 'edit') json_out(['ok' => false, 'error' => 'Неизвестное действие.'], 422);
$title = post_str('title');
$genre = post_str('genre');
$tags = post_str('tags');
$errors = collect_errors(['title' => v_title($title), 'genre' => v_genre($genre), 'tags' => v_tags($tags)]);
if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);
db_query('UPDATE works SET title = ?, genre = ?, tags = ?, is_public = ?, allow_download = ? WHERE id = ? AND photographer_id = ?',
    [$title, $genre, json_encode(parse_tags($tags), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
     (int) !empty($_POST['public']), (int) !empty($_POST['download']), $id, $owner]);
json_out(['ok' => true, 'redirect' => 'cabinet.php']);
