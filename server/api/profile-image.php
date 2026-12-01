<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../images.php';
api_guard();
if (!is_role(ROLE_PHOTOGRAPHER)) {
    json_out(['ok' => false, 'error' => 'Изменять фото может только фотограф.'], 403);
}
$kind = post_str('kind');
if (!in_array($kind, ['avatar', 'banner'], true)) {
    json_out(['ok' => false, 'error' => 'Неизвестный тип изображения.'], 422);
}
$id = (int) current_user()['id'];
if (post_str('action') === 'delete') {
    db_query('DELETE FROM profile_images WHERE photographer_id = ? AND kind = ?', [$id, $kind]);
} else {
    $file = isset($_FILES['file']) && is_array($_FILES['file']) ? $_FILES['file'] : null;
    if ($error = v_image_upload($file)) {
        json_out(['ok' => false, 'errors' => ['file' => $error]], 422);
    }
    try {
        save_profile_image($id, $kind, $file);
    } catch (DomainException $error) {
        json_out(['ok' => false, 'errors' => ['file' => $error->getMessage()]], 422);
    }
}
json_out(['ok' => true, 'redirect' => 'cabinet.php?section=profile']);
