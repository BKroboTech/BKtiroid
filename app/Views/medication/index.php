<?php
/** @var array<string, mixed> $medication */
/** @var list<array<string, mixed>> $strengths */
/** @var array<string, mixed>|null $plan */
/** @var array<int, int> $planned */
/** @var int $days */
/** @var string|null $flash */
/** @var string|null $error */
$composition = require __DIR__ . '/../partials/composition.php';
$enabled = array_values(array_filter($strengths, static fn ($s) => (int) $s['enabled'] === 1));
$ingredient = (string) ($medication['ingredient'] ?? '');
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('medication.title')) ?></h1>

<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="med-card">
  <p class="med-card__sub"><?= e((string) $medication['name']) ?><?= $ingredient !== '' ? ' · ' . e(t('ingredient.' . $ingredient)) : '' ?></p>
  <?php if ($plan !== null): ?>
    <p class="med-card__dose"><?= e((string) $plan['data']['target_ug']) ?> <span><?= e(t('medication.per_day')) ?></span></p>
    <p class="med-card__sub"><?= e($composition($plan['data']['tablets'])) ?></p>
  <?php else: ?>
    <p class="med-card__dose med-card__dose--empty"><?= e(t('medication.no_plan')) ?></p>
  <?php endif; ?>
  <p class="med-card__chip"><?= e(t('medication.since', ['date' => format_date((string) $medication['started_on']), 'days' => $days])) ?></p>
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
    <form class="form" method="post" action="/medication/plan" data-plan-form>
      <?= csrf_field() ?>
      <?php foreach ($enabled as $s): ?>
        <?php $sid = (int) $s['id']; $qty = $planned[$sid] ?? 0; ?>
        <label class="field field--inline" for="qty_<?= $sid ?>">
          <span class="field__label"><?= e(mcg((int) $s['strength_ug'])) ?></span>
          <select class="select select--qty" id="qty_<?= $sid ?>" name="qty_<?= $sid ?>" data-ug="<?= e((string) $s['strength_ug']) ?>">
            <?php for ($i = 0; $i <= \App\Services\MedicationService::MAX_TABLETS_PER_STRENGTH; $i++): ?>
              <option value="<?= $i ?>"<?= $i === $qty ? ' selected' : '' ?>><?= e(t('medication.plan.tablets', ['count' => $i])) ?></option>
            <?php endfor; ?>
          </select>
        </label>
      <?php endforeach; ?>
      <p class="plan-total" data-plan-total data-template="<?= e(t('medication.plan.total', ['total' => t('dose.mcg', ['value' => '{total}'])])) ?>"><?= e(t('medication.plan.total', ['total' => mcg((int) ($plan['data']['target_ug'] ?? 0))])) ?></p>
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
