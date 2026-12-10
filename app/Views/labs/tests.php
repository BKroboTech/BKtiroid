<?php
/** @var array<int, array<string, mixed>> $tests */
/** @var array<string, string> $values */
/** @var string|null $flash */
/** @var string|null $error */
?>
<a class="back-link" href="/labs"><?= icon('chevron-left') ?><span><?= e(t('nav.labs')) ?></span></a>
<h1 class="h1"><?= e(t('lab.tests.title')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="card" aria-labelledby="visible-title">
  <h2 class="h3" id="visible-title"><?= e(t('lab.tests.visible')) ?></h2>
  <p class="muted small"><?= e(t('lab.tests.visible_hint')) ?></p>
  <ul class="value-list">
    <?php foreach ($tests as $t): ?>
      <li class="value-row">
        <span class="value-row__text">
          <span class="value-row__name"><?= e(lab_name($t)) ?></span>
          <span class="value-row__meta"><?= e(implode(', ', array_keys($t['units']))) ?><?= $t['custom'] ? ' · ' . e(t('lab.tests.custom')) : '' ?></span>
        </span>
        <form method="post" action="/labs/tests/<?= e((string) $t['id']) ?>/toggle">
          <?= csrf_field() ?>
          <button class="switch<?= $t['visible'] ? ' is-on' : '' ?>" type="submit" role="switch" aria-checked="<?= $t['visible'] ? 'true' : 'false' ?>" aria-label="<?= e(t('lab.tests.show', ['name' => lab_name($t)])) ?>"><span class="switch__knob"></span></button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="card" aria-labelledby="custom-title">
  <h2 class="h3" id="custom-title"><?= e(t('lab.tests.add')) ?></h2>
  <form class="form" method="post" action="/labs/tests">
    <?= csrf_field() ?>
    <div class="form__row form__row--half">
      <label class="field" for="name">
        <span class="field__label"><?= e(t('lab.tests.name')) ?></span>
        <input class="input" id="name" name="name" maxlength="80" value="<?= e($values['name']) ?>" required>
      </label>
      <label class="field" for="unit">
        <span class="field__label"><?= e(t('lab.unit')) ?></span>
        <input class="input" id="unit" name="unit" maxlength="20" value="<?= e($values['unit']) ?>" placeholder="<?= e(t('lab.tests.unit_placeholder')) ?>" required>
      </label>
    </div>
    <div class="form__row form__row--half">
      <label class="field" for="ref_low">
        <span class="field__label"><?= e(t('lab.ref_low')) ?></span>
        <input class="input" id="ref_low" name="ref_low" inputmode="decimal" maxlength="16" value="<?= e($values['ref_low']) ?>">
      </label>
      <label class="field" for="ref_high">
        <span class="field__label"><?= e(t('lab.ref_high')) ?></span>
        <input class="input" id="ref_high" name="ref_high" inputmode="decimal" maxlength="16" value="<?= e($values['ref_high']) ?>">
      </label>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= icon('plus') ?><span><?= e(t('lab.tests.add')) ?></span></button>
  </form>
</section>
