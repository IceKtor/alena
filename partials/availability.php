<?php
/** $calendarProfile — профиль; $calendarOwner — режим управления. */
$today = new DateTimeImmutable('today');
$lastDay = $today->modify('+1 year');
$monthInput = $_GET['calendar'] ?? '';
$month = is_string($monthInput) ? DateTimeImmutable::createFromFormat('!Y-m', $monthInput) : false;
if (!$month || $month->format('Y-m') !== $monthInput || $month < $today->modify('first day of this month')
    || $month > $lastDay->modify('first day of this month')) {
    $month = $today->modify('first day of this month');
}
$busyDates = db_query('SELECT booked_on FROM booked_dates WHERE photographer_id = ? AND booked_on BETWEEN ? AND ?',
    [$calendarProfile['id'], $month->format('Y-m-d'), $month->modify('last day of this month')->format('Y-m-d')])->fetchAll(PDO::FETCH_COLUMN);
$months = ['январь','февраль','март','апрель','май','июнь','июль','август','сентябрь','октябрь','ноябрь','декабрь'];
$calendarLink = static fn($m) => ($calendarOwner
    ? url('cabinet.php', ['section' => 'profile', 'calendar' => $m->format('Y-m')])
    : url('photographer.php', ['id' => $calendarProfile['id'], 'calendar' => $m->format('Y-m')])) . '#availability';
?>
<section class="availability" id="availability" aria-labelledby="calendar-title">
  <h2 id="calendar-title">Календарь записи</h2>
  <p class="small"><?= $calendarOwner ? 'Нажмите на день, чтобы отметить его занятым или снова открыть для заявок.' : 'Занятые дни недоступны для записи. Выберите свободный день для заявки.' ?></p>
  <div class="calendar-nav">
    <?php if ($month > $today->modify('first day of this month')): ?><a class="btn btn--sm" aria-label="Предыдущий месяц" href="<?= e($calendarLink($month->modify('-1 month'))) ?>">←</a><?php else: ?><span></span><?php endif; ?>
    <strong><?= e($months[(int) $month->format('n') - 1] . ' ' . $month->format('Y')) ?></strong>
    <?php if ($month < $lastDay->modify('first day of this month')): ?><a class="btn btn--sm" aria-label="Следующий месяц" href="<?= e($calendarLink($month->modify('+1 month'))) ?>">→</a><?php else: ?><span></span><?php endif; ?>
  </div>
  <div class="calendar-grid">
    <?php foreach (['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $weekday): ?><span class="calendar-weekday"><?= $weekday ?></span><?php endforeach; ?>
    <?php for ($blank = 1; $blank < (int) $month->format('N'); $blank++): ?><span></span><?php endfor; ?>
    <?php for ($day = 1; $day <= (int) $month->format('t'); $day++):
        $date = $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day);
        $iso = $date->format('Y-m-d');
        $busy = in_array($iso, $busyDates, true);
        $disabled = $date < $today || $date > $lastDay;
        $label = $date->format('d.m.Y') . ($busy ? ' — занято' : ' — свободно');
    ?>
      <?php if ($calendarOwner && !$disabled): ?>
        <form data-api="server/api/availability.php">
          <input type="hidden" name="date" value="<?= $iso ?>">
          <input type="hidden" name="action" value="<?= $busy ? 'free' : 'busy' ?>">
          <button type="submit" class="calendar-day<?= $busy ? ' is-busy' : '' ?>" aria-label="<?= e($label . ($busy ? '. Освободить' : '. Сделать занятым')) ?>" aria-pressed="<?= $busy ? 'true' : 'false' ?>"><?= $day ?></button>
          <p data-form-error class="err" role="alert"></p>
        </form>
      <?php else: ?>
        <button type="button" class="calendar-day<?= $busy ? ' is-busy' : '' ?>" aria-label="<?= e($label) ?>"<?= $disabled || $busy || $calendarOwner || ($isOwn ?? false) ? ' disabled' : '' ?> data-open-request data-date="<?= $iso ?>" data-id="<?= $calendarProfile['id'] ?>" data-name="<?= e($calendarProfile['name']) ?>" data-avatar="<?= e(photo_url($calendarProfile['avatar'])) ?>"><?= $day ?></button>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <p class="small">Зачёркнутые дни заняты. Остальные доступны для заявки; окончательную запись подтверждает фотограф. Отправка заявки сама по себе не блокирует день.</p>
</section>
