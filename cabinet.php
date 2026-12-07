<?php
/** Личный кабинет фотографа (ФТ-09 … ФТ-12, ФТ-19). Доступен только роли «фотограф» (ТЗ 8.5). */
declare(strict_types=1);
require __DIR__ . '/server/bootstrap.php';

page_start(['title' => 'Личный кабинет', 'nav' => '', 'noindex' => true]); // закрыт от индексации (ТЗ 16.1)

if (!is_role(ROLE_PHOTOGRAPHER)) {
    http_response_code(current_user() ? 403 : 401);
    require __DIR__ . '/partials/header.php';
    ?>
    <section class="ph">
      <div class="empty">
        <h1>Личный кабинет</h1>
        <?php if (current_user()): ?>
          <p class="mt">Кабинет доступен только фотографам. Вы вошли как заказчик.</p>
          <a class="btn btn--primary" href="photographers.php">Найти фотографа</a>
        <?php else: ?>
          <p class="mt">Войдите как фотограф, чтобы управлять портфолио и заявками.</p>
          <button type="button" class="btn btn--primary" data-open-modal="login" data-autoopen>Войти</button>
        <?php endif; ?>
      </div>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$user    = current_user();
$me      = photographer_by_id((int) $user['id']);
$sections = [
    'works'    => ['Мои работы', 'image'],
    'profile'  => ['Профиль', 'camera'],
    'requests' => ['Заявки', 'mail'],
    'stats'    => ['Статистика', 'eye'],
    'settings' => ['Настройки', 'sliders'],
];
$section = (string) ($_GET['section'] ?? 'works');
$section = isset($sections[$section]) ? $section : 'works';

$stats    = photographer_stats((int) $user['id']);
$requests = photographer_requests((int) $user['id']);
$newCount = count(array_filter($requests, fn($r) => $r['status'] === 'new'));
$myWorks  = $me ? photographer_works($me, true) : [];
$statusLabels = ['new' => 'Новая', 'viewed' => 'Просмотрена', 'done' => 'Обработана'];

require __DIR__ . '/partials/header.php';
?>

<div class="cab">
  <nav class="cnav" aria-label="Разделы кабинета">
    <?php foreach ($sections as $key => [$label, $ico]): ?>
      <a href="<?= e(url('cabinet.php', ['section' => $key !== 'works' ? $key : null])) ?>"<?= $section === $key ? ' class="is-active" aria-current="page"' : '' ?>>
        <span><?= e($label) ?></span>
        <?php if ($key === 'requests' && $newCount): ?><b class="count" aria-label="новых: <?= $newCount ?>"><?= $newCount ?></b><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="cab__main">
    <?php if ($section === 'works'): ?>
      <div class="chead">
        <h1>Мои работы</h1>
        <button type="button" class="btn btn--primary" data-open-modal="work">Загрузить работу</button>
      </div>
      <ul class="met">
        <li><strong><?= number_format((int) $stats['views'], 0, ',', "\u{00A0}") ?></strong><span>просмотров профиля за месяц</span></li>
        <li><strong><?= $stats['requests'] ?></strong><span>новых заявок</span></li>
        <li><strong><?= $stats['favorites'] ?></strong><span>добавили в избранное</span></li>
      </ul>
      <?php $publishedCount = count(array_filter($myWorks, fn($w) => (bool) $w['is_public'])); ?>
      <h2 class="sh3">Опубликовано <?= $publishedCount ?> <span class="small mt">· всего работ <?= count($myWorks) ?></span></h2>
      <div class="wg">
        <?php foreach (array_reverse($myWorks) as $w): ?>
          <figure>
            <div class="im"><?= img_tag($w['file'], $w['title']) ?>
              <button type="button" class="ed" data-edit-work="<?= e(json_encode(['id' => $w['id'], 'title' => $w['title'], 'genre' => $w['genre'], 'tags' => implode(', ', json_decode($w['tags'] ?? '[]', true) ?: []), 'public' => (bool) $w['is_public'], 'download' => (bool) $w['allow_download']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" aria-label="Изменить работу «<?= e($w['title']) ?>»"><?= icon('pencil') ?></button>
            </div>
            <figcaption><?= e($w['title']) ?><span><?= $w['is_public'] ? 'В портфолио' : 'Скрыта' ?></span></figcaption>
            <button type="button" class="text-link work-delete" data-delete-work="<?= (int) $w['id'] ?>" data-work-name="<?= e($w['title']) ?>">Удалить работу</button>
          </figure>
        <?php endforeach; ?>
      </div>

      <div class="dz" data-dropzone>
        <?= icon('upload') ?>
        <div class="dz__text"><b>Перетащите фото сюда</b><span>JPG или PNG до 10 МБ. Можно выбрать сразу несколько файлов.</span></div>
        <label class="btn" for="dz-files">Выбрать файлы</label>
        <input class="sr-only" id="dz-files" type="file" accept="image/jpeg,image/png" multiple>
      </div>

    <?php elseif ($section === 'profile'): ?>
      <div class="chead"><h1>Профиль</h1></div>
      <a class="text-link" href="<?= e(url('photographer.php', ['id' => $user['id']])) ?>">Посмотреть мой профиль →</a>
      <div class="profile-media">
        <?php foreach (['avatar' => 'Фото профиля', 'banner' => 'Баннер профиля'] as $kind => $label): ?>
          <section>
            <h2 class="sh3"><?= $label ?></h2>
            <img class="profile-media__<?= $kind ?>" src="<?= e(photo_url($me[$kind] ?? ($kind === 'avatar' ? 'avatar1.jpg' : 'cover.jpg'))) ?>" alt="<?= $label ?>" data-media-preview="<?= $kind ?>">
            <form class="form" data-api="server/api/profile-image.php" enctype="multipart/form-data">
              <input type="hidden" name="kind" value="<?= $kind ?>">
              <div class="field">
                <label for="image-<?= $kind ?>">Выбрать <?= $kind === 'avatar' ? 'фото' : 'баннер' ?></label>
                <input id="image-<?= $kind ?>" type="file" name="file" accept="image/jpeg,image/png" required data-media-input="<?= $kind ?>">
                <p class="err" data-error-for="file" role="alert"></p>
              </div>
              <p class="small">JPG или PNG до 10 МБ и 12 Мп. <?= $kind === 'avatar' ? 'Лучше квадратное фото.' : 'Лучше горизонтальное изображение.' ?></p>
              <p class="form__error" data-form-error role="alert"></p>
              <button type="submit" class="btn">Сохранить <?= $kind === 'avatar' ? 'фото' : 'баннер' ?></button>
            </form>
            <?php if (str_starts_with($me[$kind] ?? '', 'profile:')): ?>
              <form class="mt" data-api="server/api/profile-image.php">
                <input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="action" value="delete">
                <button type="submit" class="text-link">Вернуть стандартное изображение</button>
                <p class="err" data-form-error role="alert"></p>
              </form>
            <?php endif; ?>
          </section>
        <?php endforeach; ?>
      </div>
      <form class="form" style="max-width:640px" data-api="server/api/profile.php">
        <div class="form-row">
          <div class="field">
            <label for="p-name"><small>Имя</small></label>
            <div class="v"><input id="p-name" name="name" maxlength="50" value="<?= e($me['name'] ?? $user['name']) ?>" required></div>
            <p class="err" data-error-for="name" role="alert"></p>
          </div>
          <div class="field">
            <label for="p-city"><small>Город</small></label>
            <div class="v v--select"><select id="p-city" name="city"><?php foreach (cities() as $c): ?><option<?= ($me['city'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select><?= icon('chevron') ?></div>
            <p class="err" data-error-for="city" role="alert"></p>
          </div>
        </div>
        <div class="field">
          <label for="p-price"><small>Цена «от», ₽ за час</small></label>
          <div class="v"><input id="p-price" name="price" type="number" min="<?= PRICE_MIN ?>" max="<?= PRICE_MAX ?>" value="<?= (int) ($me['price'] ?? 3000) ?>" required></div>
          <p class="err" data-error-for="price" role="alert"></p>
        </div>
        <div class="field">
          <label for="p-experience"><small>Опыт работы, лет</small></label>
          <div class="v"><input id="p-experience" name="experience" type="number" min="0" max="80" step="1" value="<?= (int) ($me['exp'] ?? 0) ?>" required aria-describedby="p-experience-hint p-experience-error"></div>
          <p class="small mt" id="p-experience-hint">Количество полных лет работы фотографом. Если только начинаете, укажите 0.</p>
          <p class="err" id="p-experience-error" data-error-for="experience" role="alert"></p>
        </div>
        <div class="field">
          <label for="p-about"><small>Об авторе</small></label>
          <div class="v v--area"><textarea id="p-about" name="about" rows="4" maxlength="1000"><?= e($me['about'] ?? '') ?></textarea></div>
          <p class="err" data-error-for="about" role="alert"></p>
        </div>
        <fieldset class="field">
          <legend>Жанры</legend>
          <?php foreach (genres() as $slug => $label): ?>
            <label class="chk"><input type="checkbox" name="genres[]" value="<?= e($slug) ?>"<?= in_array($slug, $me['genres'] ?? [], true) ? ' checked' : '' ?>><s><?= icon('check') ?></s><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <fieldset class="field">
          <legend>Возможности съёмки</legend>
          <?php foreach (['night' => 'Ночная съёмка', 'video' => 'Видеосъёмка', 'trip' => 'Выезд в район'] as $key => $label): ?>
            <label class="chk"><input type="checkbox" name="<?= $key ?>" value="1"<?= !empty($me[$key]) ? ' checked' : '' ?>><s><?= icon('check') ?></s><span><?= $label ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <p class="form__error" data-form-error role="alert"></p>
        <div><button type="submit" class="btn btn--primary">Сохранить</button></div>
      </form>

      <section class="services-editor" id="services-editor" aria-labelledby="services-title">
        <h2 id="services-title">Услуги и цены</h2>
        <p class="small mt">Укажите до 20 услуг. Цена — в рублях за описанную услугу; 0 означает бесплатно. Общая цена за час в профиле настраивается выше.</p>
        <form class="form" data-api="server/api/services.php" data-services-editor>
          <input type="hidden" name="services_present" value="1">
          <div class="service-rows" data-service-rows>
            <?php $myServices = $me ? photographer_services($me) : []; ?>
            <?php foreach ($myServices as $i => $service): ?>
              <div class="service-row" data-service-row>
                <div class="field">
                  <label for="service-title-<?= $i ?>" data-service-label="title"><small>Название услуги</small></label>
                  <div class="v"><input id="service-title-<?= $i ?>" name="titles[]" maxlength="100" value="<?= e($service['title']) ?>" placeholder="Например, семейная съёмка"></div>
                </div>
                <div class="field">
                  <label for="service-price-<?= $i ?>" data-service-label="price"><small>Цена от, ₽</small></label>
                  <div class="v"><input id="service-price-<?= $i ?>" name="prices[]" type="number" min="0" max="1000000" step="1" value="<?= (int) $service['price'] ?>" placeholder="5000"></div>
                </div>
                <button type="button" class="btn btn--sm" data-service-remove aria-label="Удалить услугу <?= $i + 1 ?>">Удалить</button>
              </div>
            <?php endforeach; ?>
          </div>
          <p class="small mt" data-service-empty<?= $myServices ? ' hidden' : '' ?>>Услуг пока нет. Нажмите «Добавить услугу», чтобы заполнить список.</p>
          <p class="err" data-error-for="services" role="alert"></p>
          <p class="form__error" data-form-error role="alert"></p>
          <div class="service-actions">
            <button type="button" class="btn" data-service-add>Добавить услугу</button>
            <button type="submit" class="btn btn--primary">Сохранить услуги</button>
          </div>
        </form>
        <template data-service-template>
          <div class="service-row" data-service-row>
            <div class="field"><label data-service-label="title"><small>Название услуги</small></label><div class="v"><input name="titles[]" maxlength="100" placeholder="Например, семейная съёмка"></div></div>
            <div class="field"><label data-service-label="price"><small>Цена от, ₽</small></label><div class="v"><input name="prices[]" type="number" min="0" max="1000000" step="1" placeholder="5000"></div></div>
            <button type="button" class="btn btn--sm" data-service-remove>Удалить</button>
          </div>
        </template>
      </section>

      <?php $calendarProfile = $me; $calendarOwner = true; require __DIR__ . '/partials/availability.php'; ?>

    <?php elseif ($section === 'requests'): ?>
      <div class="chead"><h1>Заявки</h1><span class="mt"><?= $newCount ?> <?= plural($newCount, 'новая', 'новых', 'новых') ?> из <?= count($requests) ?></span></div>
      <?php if (!$requests): ?>
        <div class="empty"><p class="mt">Заявок пока нет.</p></div>
      <?php else: ?>
        <div class="rq">
          <?php foreach ($requests as $r): ?>
            <article>
              <div class="who"><b><?= e($r['name']) ?></b><span><?= e($r['created']) ?></span></div>
              <div class="msg">
                <p><?= e($r['message']) ?></p>
                <small><span><?= e(genre_name($r['genre'])) ?></span><span>съёмка: <?= e($r['date']) ?></span><span><?= e($r['contact']) ?></span></small>
              </div>
              <div class="st">
                <span class="tag tag--<?= e($r['status']) ?>"><i></i><?= e($statusLabels[$r['status']]) ?></span>
                <form class="field" data-api="server/api/request-status.php">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <label class="sr-only" for="st-<?= $r['id'] ?>">Статус заявки</label>
                  <div class="v v--select"><select id="st-<?= $r['id'] ?>" name="status">
                    <?php foreach ($statusLabels as $k => $l): ?><option value="<?= $k ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                  </select><?= icon('chevron') ?></div>
                  <button type="submit" class="btn btn--sm">Сохранить</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php elseif ($section === 'stats'): ?>
      <div class="chead"><h1>Статистика</h1></div>
      <ul class="met">
        <li><strong><?= number_format((int) $stats['views'], 0, ',', "\u{00A0}") ?></strong><span>просмотров профиля за месяц</span></li>
        <li><strong><?= $stats['monthly_requests'] ?></strong><span>заявок за месяц</span></li>
        <li><strong><?= $stats['favorites'] ?></strong><span>добавили в избранное</span></li>
      </ul>
      <p class="note">Просмотры собственного профиля не учитываются.</p>

    <?php else: ?>
      <div class="chead"><h1>Настройки</h1></div>
      <form class="form account-form" data-api="server/api/account.php">
        <h2 class="sh3">Смена пароля</h2>
        <input type="hidden" name="action" value="password">
        <div class="field"><label for="account-current">Текущий пароль</label><div class="v"><input id="account-current" name="current_password" type="password" autocomplete="current-password" required></div><p class="err" data-error-for="current_password" role="alert"></p></div>
        <div class="field"><label for="account-new">Новый пароль</label><div class="v"><input id="account-new" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="new-password-hint"></div><p id="new-password-hint" class="small mt">От 8 символов, с буквой и цифрой, до 72 байт.</p><p class="err" data-error-for="new_password" role="alert"></p></div>
        <div class="field"><label for="account-confirm">Повторите новый пароль</label><div class="v"><input id="account-confirm" name="confirm_password" type="password" autocomplete="new-password" required></div><p class="err" data-error-for="confirm_password" role="alert"></p></div>
        <p class="form__error" data-form-error role="alert"></p>
        <div><button type="submit" class="btn btn--primary">Изменить пароль</button></div>
      </form>
      <section class="account-form"><h2 class="sh3">Почтовые уведомления</h2><p class="mt">Отправка уведомлений на почту пока недоступна.</p></section>
      <section class="account-form"><h2 class="sh3">Удаление аккаунта</h2><p class="mt">Профиль, работы и связанные данные будут удалены без возможности восстановления.</p><button type="button" class="btn mt" data-open-modal="account-delete">Удалить аккаунт</button></section>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
