<?php
/** Изображения профиля публичны, исходные имена файлов не используются. */
declare(strict_types=1);
require __DIR__ . '/server/bootstrap.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$kind = $_GET['kind'] ?? '';
$image = $id && in_array($kind, ['avatar', 'banner'], true)
    ? db_query('SELECT mime, image_data FROM profile_images WHERE photographer_id = ? AND kind = ?', [$id, $kind])->fetch()
    : false;
if (!$image) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $image['mime']);
header('Cache-Control: no-cache');
echo $image['image_data'];
