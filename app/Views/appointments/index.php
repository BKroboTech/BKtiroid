<?php
/** @var array{upcoming: list<array<string, mixed>>, past: list<array<string, mixed>>, today: string} $a */
/** @var array<string, string> $values */
/** @var string|null $flash */
/** @var string|null $error */
$when = static function (array $ap): string {
    $days = (int) $ap['days'];
    $rel = $days === 0 ? t('appointment.today') : ($days === 1 ? t('appointment.tomorrow') : t('appointment.in_days', ['days' => $days]));

    return $days < 0 ? '' : $rel;
};
?>
<a class="back-link" href="/labs"><?= icon('chevron-left') ?><span><?= e(t('nav.labs')) ?></span></a>
<h1 class="h1"><?= e(t('appointment.title')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="card" aria-labelledby="upcoming-title">
  <h2 class="h3" id="upcoming-title"><?= e(t('appointment.upcoming')) ?></h2>
  <?php if ($a['upcoming'] === []): ?>
    <p class="muted"><?= e(t('appointment.none')) ?></p>
  <?php else: ?>
    <ul class="value-list">
      <?php foreach ($a['upcoming'] as $ap): ?>
        <li class="value-row">
          <?= icon($ap['kind'] === 'lab' ? 'chart' : 'stethoscope') ?>
          <span class="value-row__text">
            <span class="value-row__name"><?= e(t('appointment.kind.' . $ap['kind'])) ?> · <?= e(format_date((string) $ap['local_date'])) ?><?= $ap['local_time'] !== null ? ' · ' . e((string) $ap['local_time']) : '' ?></span>
            <span class="value-row__meta"><?= e(implode(' · ', array_filter([$when($ap), (string) ($ap['note'] ?? '')], static fn ($v) => $v !== ''))) ?></span>
          </span>
          <form method="post" action="/appointments/<?= e((string) $ap['id']) ?>/delete">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('appointment.delete', ['kind' => t('appointment.kind.' . $ap['kind']), 'date' => format_date((string) $ap['local_date'])])) ?>"><?= icon('x') ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <p class="hint"><?= e(t('appointment.reminder_hint')) ?></p>
</section>

<section class="card" aria-labelledby="add-title">
  <h2 class="h3" id="add-title"><?= e(t('appointment.add')) ?></h2>
  <form class="form" method="post" action="/appointments">
    <?= csrf_field() ?>
    <fieldset class="segmented segmented--2 segmented--radio">
      <legend class="visually-hidden"><?= e(t('appointment.kind_label')) ?></legend>
      <?php foreach (['lab', 'doctor'] as $k): ?>
        <label class="segmented__item">
          <input type="radio" name="kind" value="<?= $k ?>"<?= $values['kind'] === $k ? ' checked' : '' ?>>
          <span><?= e(t('appointment.kind.' . $k)) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div class="form__row form__row--half">
      <label class="field" for="ap_date">
        <span class="field__label"><?= e(t('lab.date')) ?></span>
        <input class="input" type="date" id="ap_date" name="date" min="<?= e($a['today']) ?>" value="<?= e($values['date']) ?>" required>
      </label>
      <label class="field" for="ap_time">
        <span class="field__label"><?= e(t('appointment.time')) ?></span>
        <input class="input" type="time" id="ap_time" name="time" value="<?= e($values['time']) ?>">
      </label>
    </div>
    <label class="field" for="ap_note">
      <span class="field__label"><?= e(t('lab.note')) ?></span>
      <input class="input" id="ap_note" name="note" maxlength="255" value="<?= e($values['note']) ?>" placeholder="<?= e(t('appointment.note_placeholder')) ?>">
    </label>
    <button class="btn btn--accent btn--block" type="submit"><?= icon('plus') ?><span><?= e(t('appointment.save')) ?></span></button>
  </form>
</section>

<?php if ($a['past'] !== []): ?>
  <section class="card" aria-labelledby="past-title">
    <h2 class="h3" id="past-title"><?= e(t('appointment.past')) ?></h2>
    <ul class="value-list">
      <?php foreach ($a['past'] as $ap): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e(t('appointment.kind.' . $ap['kind'])) ?> · <?= e(format_date((string) $ap['local_date'])) ?></span>
            <?php if (($ap['note'] ?? '') !== ''): ?><span class="value-row__meta"><?= e((string) $ap['note']) ?></span><?php endif; ?>
          </span>
          <form method="post" action="/appointments/<?= e((string) $ap['id']) ?>/delete">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('appointment.delete', ['kind' => t('appointment.kind.' . $ap['kind']), 'date' => format_date((string) $ap['local_date'])])) ?>"><?= icon('x') ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
