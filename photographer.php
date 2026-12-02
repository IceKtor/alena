<?php
/** Профиль фотографа (ФТ-05, ФТ-16, ФТ-19). */
declare(strict_types=1);
require __DIR__ . '/server/bootstrap.php';

$p = photographer_by_id((int) ($_GET['id'] ?? 0));
if (!$p) {
    not_found();
}
$works    = photographer_works($p);
$services = photographer_services($p);
$back     = $_SESSION['catalog_back'] ?? 'photographers.php';
$isOwn    = is_role(ROLE_PHOTOGRAPHER) && (int) current_user()['id'] === $p['id'];
$expText  = $p['exp'] . ' ' . plural($p['exp'], 'год', 'года', 'лет');

if (!$isOwn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    record_profile_view($p['id']);
}
$reviews = db_query('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.author_id
    WHERE r.photographer_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 50', [$p['id']])->fetchAll();
$reviewStats = db_query('SELECT COUNT(*) AS total, ROUND(AVG(rating), 1) AS average FROM reviews WHERE photographer_id = ?', [$p['id']])->fetch();
$myReview = is_role(ROLE_CLIENT) ? db_query('SELECT rating, body FROM reviews WHERE photographer_id = ? AND author_id = ?', [$p['id'], current_user()['id']])->fetch() : false;

page_start([
    'title'       => $p['name'] . ' — фотограф, ' . $p['city'],
    'description' => $p['name'] . ': ' . mb_strtolower(genre_names($p['genres'])) . ' съёмка, ' . $p['city'] . '. Портфолио, услуги и цены от ' . $p['price'] . ' ₽ за час.',
    'nav'         => 'catalog',
    'body_class'  => $isOwn ? '' : 'has-stick',
]);
require __DIR__ . '/partials/header.php';
?>

<div class="cover">
  <img src="<?= e(photo_url($p['banner'])) ?>" alt="Баннер профиля <?= e($p['name']) ?>" width="1440" height="400">
  <a class="crumb-back" href="<?= e($back) ?>">Назад в каталог</a>
</div>

<section class="pf">
  <div class="pf__info">
    <img class="avatar avatar--xl" src="<?= e(photo_url($p['avatar'])) ?>" alt="<?= e($p['name']) ?>" width="150" height="150">
    <h1><?= e($p['name']) ?></h1>
    <p class="pf__meta">
      <span class="city"><?= icon('pin') ?><?= e($p['city']) ?>, опыт <?= e($expText) ?></span>
      <span class="genres"><?php foreach ($p['genres'] as $i => $g): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('photographers.php', ['genre' => [$g]])) ?>"><?= e($i ? mb_strtolower(genre_name($g)) : genre_name($g)) ?></a><?php endforeach; ?></span>
    </p>
  </div>
  <div class="pf__cta">
    <?php if ($isOwn): ?>
      <a class="btn" href="cabinet.php?section=profile">Редактировать профиль</a>
    <?php else: ?>
      <div class="pf__buttons"><?= fav_button($p['id'], 'Добавить в избранное') ?><button type="button" class="btn btn--primary btn--lg" data-open-request data-id="<?= $p['id'] ?>" data-name="<?= e($p['name']) ?>" data-dative="<?= e(dative_first_name($p['name'])) ?>" data-avatar="<?= e(photo_url($p['avatar'])) ?>">Связаться</button></div>
    <?php endif; ?>
    <span class="pr">от <?= e(money($p['price'])) ?> в час</span>
  </div>
</section>

<div class="pf-tabs">
  <div class="tabs" role="tablist" aria-label="Разделы профиля">
    <button type="button" class="tab" role="tab" id="tab-portfolio" aria-controls="panel-portfolio" aria-selected="true">Портфолио</button>
    <button type="button" class="tab" role="tab" id="tab-about" aria-controls="panel-about" aria-selected="false" tabindex="-1">Об авторе</button>
    <button type="button" class="tab" role="tab" id="tab-services" aria-controls="panel-services" aria-selected="false" tabindex="-1">Услуги и цены</button>
    <button type="button" class="tab" role="tab" id="tab-reviews" aria-controls="panel-reviews" aria-selected="false" tabindex="-1">Отзывы</button>
  </div>
</div>

<div class="pbody">
  <div>
    <div role="tabpanel" id="panel-portfolio" aria-labelledby="tab-portfolio">
      <div class="mas" data-gallery data-step="<?= GALLERY_STEP ?>">
        <?php foreach ($works as $i => $w): ?>
          <figure<?= ratio_style($w['file']) ?><?= $i >= GALLERY_STEP ? ' hidden' : '' ?>>
            <button type="button" data-lightbox="<?= e(photo_url($w['file'], true)) ?>" data-caption="<?= e($w['title'] . ' — ' . genre_name($w['genre'])) ?>">
              <?= img_tag($w['file'], $w['title'] . ' — ' . $p['name']) ?>
            </button>
            <?php if ($w['allow_download'] && $w['sample_file'] === null): ?>
              <a class="text-link" href="<?= e(url('work-image.php', ['id' => $w['id'], 'download' => 1])) ?>">Скачать фото</a>
            <?php endif; ?>
          </figure>
        <?php endforeach; ?>
      </div>
      <?php if (count($works) > GALLERY_STEP): ?>
        <div class="center"><button type="button" class="btn" data-gallery-more>Показать ещё</button></div>
      <?php endif; ?>
    </div>

    <div class="panel" role="tabpanel" id="panel-about" aria-labelledby="tab-about" hidden>
      <h2>Об авторе</h2>
      <p><?= e($p['about']) ?></p>
      <p>Стаж: <?= e($expText) ?>. Город: <?= e($p['city']) ?>. Жанры: <?= e(mb_strtolower(genre_names($p['genres']))) ?>.</p>
    </div>

    <div class="panel" role="tabpanel" id="panel-services" aria-labelledby="tab-services" hidden>
      <h2>Услуги и цены</h2>
      <?php if ($services): ?>
        <ul class="pl services-list">
          <?php foreach ($services as $s): ?><li><span><?= e($s['title']) ?></span><span class="pr"><?= (int) $s['price'] === 0 ? 'Бесплатно' : 'от ' . e(money((int) $s['price'])) ?></span></li><?php endforeach; ?>
        </ul>
        <?= price_note() ?>
      <?php else: ?>
        <p>Фотограф пока не добавил услуги. Стоимость и детали съёмки можно уточнить при обращении.</p>
        <?php if ($isOwn): ?><a class="btn" href="cabinet.php?section=profile#services-editor">Добавить услуги</a><?php endif; ?>
      <?php endif; ?>
    </div>

    <div class="panel" role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" hidden>
      <h2 id="reviews">Отзывы<?= $reviewStats['total'] ? ' · ' . (int) $reviewStats['total'] : '' ?></h2>
      <?php if ($reviewStats['total']): ?><p>Средняя оценка: <strong><?= e((string) $reviewStats['average']) ?> из 5</strong></p><?php else: ?><p>Отзывов пока нет. Поделитесь впечатлениями о работе с фотографом.</p><?php endif; ?>
      <?php if (is_role(ROLE_CLIENT)): ?>
        <form class="form review-form" data-api="server/api/review.php">
          <h3><?= $myReview ? 'Ваш отзыв' : 'Оставить отзыв' ?></h3>
          <p class="small">Один отзыв от заказчика. Его можно изменить или удалить.</p>
          <input type="hidden" name="photographer_id" value="<?= $p['id'] ?>">
          <div class="field">
            <label for="review-rating">Оценка</label>
            <div class="v v--select"><select id="review-rating" name="rating" required><option value="">Выберите оценку</option><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"<?= ($myReview['rating'] ?? 0) == $rating ? ' selected' : '' ?>><?= $rating ?> из 5</option><?php endfor; ?></select></div>
            <p class="err" data-error-for="rating" role="alert"></p>
          </div>
          <div class="field">
            <label for="review-body">Как прошла съёмка?</label>
            <div class="v v--area"><textarea id="review-body" name="body" rows="4" minlength="10" maxlength="1000" required><?= e($myReview['body'] ?? '') ?></textarea></div>
            <p class="err" data-error-for="body" role="alert"></p>
          </div>
          <p class="form__error" data-form-error role="alert"></p>
          <button type="submit" class="btn btn--primary"><?= $myReview ? 'Сохранить изменения' : 'Опубликовать отзыв' ?></button>
        </form>
        <?php if ($myReview): ?><form class="mt" data-api="server/api/review.php"><input type="hidden" name="photographer_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete"><button type="submit" class="btn btn--sm">Удалить мой отзыв</button><p class="err" data-form-error role="alert"></p></form><?php endif; ?>
      <?php elseif (!current_user()): ?>
        <button type="button" class="btn" data-open-modal="login">Войти, чтобы оставить отзыв</button>
      <?php else: ?><p class="small">Отзывы оставляют заказчики. Фотограф не может изменять отзывы о себе.</p><?php endif; ?>
      <div class="review-list">
        <?php foreach ($reviews as $review): ?>
          <article class="review">
            <h3><?= e($review['name']) ?></h3>
            <p class="small"><strong><?= (int) $review['rating'] ?> из 5</strong> · <time datetime="<?= e(substr($review['created_at'], 0, 10)) ?>"><?= e(date('d.m.Y', strtotime($review['created_at']))) ?></time><?= $review['updated_at'] !== $review['created_at'] ? ' · изменён' : '' ?></p>
            <p class="review__text"><?= e($review['body']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ((int) $reviewStats['total'] > 50): ?><p class="small">Показаны 50 последних отзывов.</p><?php endif; ?>
    </div>
  </div>

  <aside class="side">
    <?php $calendarProfile = $p; $calendarOwner = $isOwn; ?>
    <?php if ($isOwn): ?><a class="btn btn--sm" href="cabinet.php?section=profile#availability">Управлять датами</a><?php $calendarOwner = false; endif; ?>
    <?php require __DIR__ . '/partials/availability.php'; ?>
  </aside>
</div>

<?php if (!$isOwn): ?>
  <div class="stick">
    <div><strong>от <?= e(money($p['price'])) ?> в час</strong><small>Ответит в течение дня</small></div>
    <button type="button" class="btn btn--primary" data-open-request data-id="<?= $p['id'] ?>" data-name="<?= e($p['name']) ?>" data-dative="<?= e(dative_first_name($p['name'])) ?>" data-avatar="<?= e(photo_url($p['avatar'])) ?>">Связаться</button>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
