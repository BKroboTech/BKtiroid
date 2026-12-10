<?php
/** @var int|null $id */
/** @var array<string, string> $values */
/** @var bool $has_current */
/** @var string|null $error */
use App\Services\SupplyService;
?>
<a class="back-link" href="/supply"><?= icon('chevron-left') ?><span><?= e(t('supply.title')) ?></span></a>
<h1 class="h1"><?= e(t($id === null ? ($has_current ? 'supply.prescription.renew' : 'supply.prescription.add') : 'supply.prescription.edit')) ?></h1>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<form class="card form" method="post" action="/supply/prescription">
  <?= csrf_field() ?>
  <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= e((string) $id) ?>"><?php endif; ?>
  <div class="form__row form__row--2">
    <label class="field" for="starts_on">
      <span class="field__label"><?= e(t('supply.prescription.starts_on')) ?></span>
      <input class="input" type="date" id="starts_on" name="starts_on" value="<?= e($values['starts_on']) ?>" required>
    </label>
    <label class="field" for="ends_on">
      <span class="field__label"><?= e(t('supply.prescription.ends_on')) ?></span>
      <input class="input" type="date" id="ends_on" name="ends_on" value="<?= e($values['ends_on']) ?>" required>
    </label>
  </div>
  <label class="field" for="number">
    <span class="field__label"><?= e(t('supply.prescription.number')) ?></span>
    <input class="input" id="number" name="number" maxlength="64" autocomplete="off" value="<?= e($values['number']) ?>">
  </label>
  <label class="field" for="rx_note">
    <span class="field__label"><?= e(t('supply.prescription.note')) ?></span>
    <input class="input" id="rx_note" name="note" maxlength="255" value="<?= e($values['note']) ?>">
  </label>
  <label class="field" for="warn_days">
    <span class="field__label"><?= e(t('supply.prescription.warn_days')) ?></span>
    <input class="input" type="number" id="warn_days" name="warn_days" min="0" max="<?= e((string) SupplyService::MAX_WARN_DAYS) ?>" step="1" inputmode="numeric" value="<?= e($values['warn_days']) ?>" required>
  </label>
  <p class="hint"><?= e(t('supply.prescription.hint')) ?></p>
  <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('supply.prescription.save')) ?></span></button>
</form>
