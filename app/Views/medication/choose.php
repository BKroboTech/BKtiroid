<?php
/** @var array<string, array<string, mixed>> $catalog */
/** @var array<string, mixed>|null $active */
/** @var string $today */
/** @var array<string, string> $old */
/** @var string|null $error */
$choice = $old['choice'] ?? (string) ($active['catalog_id'] ?? '');
$startedOn = $old['started_on'] ?? $today;
?>
<?php if ($active !== null): ?>
  <a class="back-link" href="/medication"><?= icon('chevron-left') ?><span><?= e(t('medication.title')) ?></span></a>
<?php endif; ?>
<h1 class="h1"><?= e(t('medication.choose.title')) ?></h1>
<p class="muted"><?= e(t($active === null ? 'medication.choose.intro' : 'medication.choose.intro_change')) ?></p>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<form class="form" method="post" action="/medication/choose">
  <?= csrf_field() ?>
  <fieldset class="card choice-list">
    <legend class="h3"><?= e(t('medication.choose.list')) ?></legend>
    <?php foreach ($catalog as $item): ?>
      <label class="choice">
        <input type="radio" name="choice" value="<?= e($item['id']) ?>"<?= $choice === $item['id'] ? ' checked' : '' ?> required>
        <span class="choice__text">
          <span class="choice__name"><?= e($item['name']) ?></span>
          <span class="choice__detail"><?= e(t('ingredient.' . $item['ingredient'])) ?> · <?= e(t('dose.mcg', ['value' => implode(' · ', $item['strengths_ug'])])) ?></span>
        </span>
      </label>
    <?php endforeach; ?>
    <label class="choice">
      <input type="radio" name="choice" value="manual"<?= $choice === 'manual' ? ' checked' : '' ?>>
      <span class="choice__text">
        <span class="choice__name"><?= e(t('medication.choose.manual')) ?></span>
        <span class="choice__detail"><?= e(t('medication.choose.manual_hint')) ?></span>
      </span>
    </label>
    <div class="form__row form__row--2 choice-manual">
      <label class="field" for="name">
        <span class="field__label"><?= e(t('medication.field.name')) ?></span>
        <input class="input" id="name" name="name" maxlength="120" value="<?= e($old['name'] ?? '') ?>">
      </label>
      <label class="field" for="strengths">
        <span class="field__label"><?= e(t('medication.field.strengths')) ?></span>
        <input class="input" id="strengths" name="strengths" inputmode="numeric" placeholder="25, 50, 100" value="<?= e($old['strengths'] ?? '') ?>">
      </label>
    </div>
  </fieldset>

  <label class="field" for="started_on">
    <span class="field__label"><?= e(t('medication.field.started_on')) ?></span>
    <input class="input" type="date" id="started_on" name="started_on" max="<?= e($today) ?>" value="<?= e($startedOn) ?>" required>
    <span class="field__help"><?= e(t('medication.field.started_on_help')) ?></span>
  </label>
  <p class="hint"><?= e(t('medication.choose.catalog_note')) ?></p>
  <button class="btn btn--accent btn--block" type="submit"><span><?= e(t('common.continue')) ?></span><?= icon('chevron-right') ?></button>
</form>
