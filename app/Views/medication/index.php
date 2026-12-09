<?php
/** @var array<string, mixed> $medication */
/** @var list<array<string, mixed>> $strengths */
/** @var \App\Services\DosePlan|null $plan */
/** @var array<string, array<int, int>> $prefill */
/** @var string $plan_type */
/** @var string $effective_from */
/** @var string $plan_note */
/** @var string $today */
/** @var list<array<string, mixed>> $events */
/** @var string|null $flash */
/** @var string|null $error */
use App\Services\DosePlan;
use App\Services\MedicationService;
use App\Support\LocalTime;

$composition = require __DIR__ . '/../partials/composition.php';
$planLabel = require __DIR__ . '/../partials/plan_label.php';
$enabled = array_values(array_filter($strengths, static fn ($s) => (int) $s['enabled'] === 1));
$ingredient = (string) ($medication['ingredient'] ?? '');
$changes = array_values(array_filter($events, static fn ($ev) => $ev['old'] !== null));
$qtySelect = static function (string $key, array $s) use ($prefill): string {
    $sid = (int) $s['id'];
    $name = 'qty_' . $key . '_' . $sid;
    $current = (int) ($prefill[$key][$sid] ?? 0);
    $html = '<label class="qty"><span class="qty__label">' . e(mcg((int) $s['strength_ug'])) . '</span>'
        . '<select class="select select--qty" name="' . e($name) . '" data-ug="' . e((string) $s['strength_ug']) . '">';
    for ($i = 0; $i <= MedicationService::MAX_TABLETS_PER_STRENGTH; $i++) {
        $html .= '<option value="' . $i . '"' . ($i === $current ? ' selected' : '') . '>' . e(t('medication.plan.tablets', ['count' => $i])) . '</option>';
    }

    return $html . '</select></label>';
};
$rowTotal = static function (string $key) use ($prefill, $enabled): int {
    $sum = 0;
    foreach ($enabled as $s) {
        $sum += (int) $s['strength_ug'] * (int) ($prefill[$key][(int) $s['id']] ?? 0);
    }

    return $sum;
};
$sections = [
    DosePlan::DAILY => ['all' => t('medication.plan.every_day')],
    DosePlan::WEEKLY => array_combine(array_map('strval', range(1, 7)), array_map(static fn ($d) => t('date.weekday.' . $d), range(1, 7))),
    DosePlan::ALTERNATE => ['a' => t('medication.plan.day_a'), 'b' => t('medication.plan.day_b')],
];
$totalTemplate = t('dose.mcg', ['value' => '{total}']);
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('medication.title')) ?></h1>
<?php $active = 'dose'; require __DIR__ . '/../partials/med_tabs.php'; ?>

<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="med-card">
  <p class="med-card__sub"><?= e((string) $medication['name']) ?><?= $ingredient !== '' ? ' · ' . e(t('ingredient.' . $ingredient)) : '' ?></p>
  <?php if ($plan !== null): ?>
    <p class="med-card__dose"><?= e((string) $plan->targetFor($today)) ?> <span><?= e(t('medication.today_target')) ?></span></p>
    <p class="med-card__sub"><?= e($composition($plan->tabletsFor($today))) ?><?= $plan->type !== DosePlan::DAILY ? ' · ' . e($planLabel($plan->summary())) : '' ?></p>
    <p class="med-card__chip"><?= e(t('medication.dose_since', ['date' => format_date($plan->effectiveFrom), 'days' => max(0, LocalTime::daysBetween($plan->effectiveFrom, $today))])) ?></p>
  <?php else: ?>
    <p class="med-card__dose med-card__dose--empty"><?= e(t('medication.no_plan')) ?></p>
  <?php endif; ?>
  <p class="med-card__sub"><?= e(t('medication.since', ['date' => format_date((string) $medication['started_on']), 'days' => max(0, LocalTime::daysBetween((string) $medication['started_on'], $today))])) ?></p>
</section>

<section class="card" aria-labelledby="timeline-title">
  <h2 class="h3" id="timeline-title"><?= e(t('timeline.title')) ?></h2>
  <?php if ($changes === []): ?>
    <p class="muted"><?= e(t('timeline.none')) ?></p>
  <?php endif; ?>
  <ol class="timeline">
    <?php foreach ($events as $ev): ?>
      <li class="timeline__item<?= $ev['old'] === null ? ' is-start' : '' ?>">
        <span class="timeline__dot" aria-hidden="true"></span>
        <div>
          <p class="timeline__date"><?= e(format_date((string) $ev['event_date'])) ?><?= $ev['old'] === null ? ' · ' . e(t('timeline.start')) : '' ?></p>
          <p class="timeline__what">
            <?php if ($ev['type'] === 'medication'): ?>
              <?= e(t('timeline.medication', ['old' => (string) ($ev['old']['name'] ?? ''), 'new' => (string) ($ev['new']['name'] ?? '')])) ?>
            <?php elseif ($ev['old'] === null): ?>
              <?= e(t('timeline.started_with', ['plan' => $planLabel($ev['new'])])) ?>
            <?php else: ?>
              <?= e($planLabel($ev['old'])) ?> → <?= e($planLabel($ev['new'])) ?>
            <?php endif; ?>
          </p>
          <?php if (($ev['note'] ?? '') !== ''): ?><p class="timeline__note"><?= e(t('timeline.note', ['note' => (string) $ev['note']])) ?></p><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="card" id="tablets" aria-labelledby="tablets-title">
  <div class="card__head">
    <h2 class="h3" id="tablets-title"><?= e(t('medication.tablets.title')) ?></h2>
    <p class="muted small"><?= e(t('medication.tablets.hint')) ?></p>
  </div>
  <div class="tablet-grid">
    <?php foreach ($strengths as $s): ?>
      <?php $on = (int) $s['enabled'] === 1; ?>
      <form method="post" action="/medication/strengths/<?= e((string) $s['id']) ?>/toggle">
        <?= csrf_field() ?>
        <button class="tb<?= $on ? ' is-on' : '' ?>" type="submit" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="<?= e(mcg((int) $s['strength_ug'])) ?>">
          <span><?= e((string) $s['strength_ug']) ?></span><?= $on ? icon('check') : '' ?>
        </button>
      </form>
    <?php endforeach; ?>
  </div>
  <form class="inline-form" method="post" action="/medication/strengths">
    <?= csrf_field() ?>
    <label class="visually-hidden" for="strength_ug"><?= e(t('medication.tablets.custom_label')) ?></label>
    <input class="input" type="number" id="strength_ug" name="strength_ug" min="1" max="1000" step="1" inputmode="numeric" placeholder="<?= e(t('medication.tablets.custom_placeholder')) ?>" required>
    <button class="btn btn--ghost" type="submit"><?= icon('plus') ?><span><?= e(t('medication.tablets.custom_add')) ?></span></button>
  </form>
  <p class="hint"><?= e(t('medication.tablets.unit_hint')) ?></p>
</section>

<section class="card" id="plan" aria-labelledby="plan-title">
  <h2 class="h3" id="plan-title"><?= e(t('medication.plan.title')) ?></h2>
  <p class="muted small"><?= e(t('medication.plan.intro')) ?></p>
  <?php if ($enabled === []): ?>
    <p class="alert alert--info"><?= e(t('medication.plan.need_tablets')) ?></p>
  <?php else: ?>
    <form class="form plan-form" method="post" action="/medication/plan" data-plan-form>
      <?= csrf_field() ?>
      <fieldset class="plan-types">
        <legend><?= e(t('medication.plan.type')) ?></legend>
        <?php foreach (DosePlan::TYPES as $type): ?>
          <label class="radio-pill">
            <input type="radio" name="plan_type" value="<?= e($type) ?>"<?= $plan_type === $type ? ' checked' : '' ?>>
            <span><?= e(t('medication.plan.type.' . $type)) ?></span>
          </label>
        <?php endforeach; ?>
      </fieldset>

      <?php foreach ($sections as $type => $rows): ?>
        <div class="plan-section plan-section--<?= e($type) ?>">
          <?php if ($type === DosePlan::ALTERNATE): ?><p class="hint"><?= e(t('medication.plan.alternate_hint')) ?></p><?php endif; ?>
          <?php foreach ($rows as $key => $rowLabel): ?>
            <div class="plan-row" data-plan-row>
              <p class="plan-row__label"><?= e($rowLabel) ?></p>
              <div class="plan-row__qty">
                <?php foreach ($enabled as $s): ?><?= $qtySelect((string) $key, $s) ?><?php endforeach; ?>
              </div>
              <p class="plan-row__total" data-row-total data-template="<?= e($totalTemplate) ?>"><?= e(mcg($rowTotal((string) $key))) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>

      <div class="form__row form__row--2">
        <label class="field" for="effective_from">
          <span class="field__label"><?= e(t('medication.plan.effective_from')) ?></span>
          <input class="input" type="date" id="effective_from" name="effective_from" value="<?= e($effective_from) ?>" required>
        </label>
        <label class="field" for="note">
          <span class="field__label"><?= e(t('medication.plan.note')) ?></span>
          <input class="input" id="note" name="note" maxlength="255" value="<?= e($plan_note) ?>" placeholder="<?= e(t('medication.plan.note_placeholder')) ?>">
        </label>
      </div>
      <p class="hint"><?= e(t('medication.plan.effective_hint')) ?></p>
      <p class="hint"><?= e(t('medication.plan.no_advice')) ?></p>
      <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('medication.plan.save')) ?></span></button>
    </form>
    <script type="module" src="<?= e(asset('js/plan.js')) ?>"></script>
  <?php endif; ?>
</section>

<section class="card">
  <h2 class="h3"><?= e(t('medication.change.title')) ?></h2>
  <p class="muted small"><?= e(t('medication.change.text')) ?></p>
  <a class="btn btn--ghost" href="/medication/choose"><?= icon('pill') ?><span><?= e(t('medication.change.action')) ?></span></a>
</section>
