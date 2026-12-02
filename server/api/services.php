<?php
/** Услуги редактирует только владелец профиля, без идентификаторов из формы. */
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
api_guard();
if (!is_role(ROLE_PHOTOGRAPHER)) {
    json_out(['ok' => false, 'error' => 'Услуги может менять только фотограф.'], 403);
}
$titles = $_POST['titles'] ?? [];
$prices = $_POST['prices'] ?? [];
$error = null;
$services = [];
if (post_str('services_present') !== '1' || !is_array($titles) || !is_array($prices)
    || count($titles) !== count($prices) || count($titles) > 20) {
    $error = 'Добавьте не более 20 услуг с названием и ценой.';
} else {
    $titles = array_values($titles);
    $prices = array_values($prices);
    foreach ($titles as $i => $title) {
        $rawPrice = $prices[$i];
        if (!is_string($title) || !is_string($rawPrice)) {
            $error = 'Проверьте название и цену каждой услуги.';
            break;
        }
        $title = trim($title);
        $rawPrice = trim($rawPrice);
        if ($title === '' && $rawPrice === '') continue;
        $price = filter_var($rawPrice, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        if ($title === '' || mb_strlen($title) > 100 || $price === false) {
            $error = 'Услуга ' . ($i + 1) . ': укажите название до 100 символов и целую цену от 0 до 1 000 000 ₽.';
            break;
        }
        $services[] = [$title, $price];
    }
}
if ($error) json_out(['ok' => false, 'errors' => ['services' => $error]], 422);
$id = (int) current_user()['id'];
$pdo = db();
$pdo->beginTransaction();
try {
    db_query('SELECT user_id FROM photographer_profiles WHERE user_id = ? FOR UPDATE', [$id]);
    db_query('DELETE FROM services WHERE photographer_id = ?', [$id]);
    foreach ($services as [$title, $price]) {
        db_query('INSERT INTO services (photographer_id, title, price) VALUES (?, ?, ?)', [$id, $title, $price]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
json_out(['ok' => true, 'redirect' => 'cabinet.php?section=profile#services-editor']);
