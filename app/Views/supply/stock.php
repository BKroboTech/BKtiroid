<?php
/** @var list<array<string, mixed>> $items */
/** @var string|null $error */
use App\Services\SupplyService;
?>
<a class="back-link" href="/supply"><?= icon('chevron-left') ?><span><?= e(t('supply.title')) ?></span></a>
<h1 class="h1"><?= e(t('supply.stock.edit')) ?></h1>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<form class="card form" method="post" action="/supply/stock">
  <?= csrf_field() ?>
  <p class="muted small"><?= e(t('supply.stock.intro')) ?></p>
  <?php foreach ($items as $item): ?>
    <?php $sid = (int) $item['strength_id']; ?>
    <fieldset class="stock-row">
      <legend class="stock-row__title"><?= e(mcg((int) $item['ug'])) ?></legend>
      <div class="form__row form__row--2">
        <label class="field" for="count_<?= $sid ?>">
          <span class="field__label"><?= e(t('supply.stock.count_label')) ?></span>
          <input class="input" type="number" id="count_<?= $sid ?>" name="count_<?= $sid ?>" min="0" max="<?= e((string) SupplyService::MAX_STOCK) ?>" step="1" inputmode="numeric" value="<?= $item['known'] ? e((string) $item['count']) : '' ?>" placeholder="<?= e(t('supply.stock.count_placeholder')) ?>">
        </label>
        <label class="field" for="limit_<?= $sid ?>">
          <span class="field__label"><?= e(t('supply.stock.limit_label')) ?></span>
          <input class="input" type="number" id="limit_<?= $sid ?>" name="limit_<?= $sid ?>" min="0" max="<?= e((string) SupplyService::MAX_WARN_LIMIT) ?>" step="1" inputmode="numeric" value="<?= e((string) $item['warn_limit']) ?>" required>
        </label>
      </div>
    </fieldset>
  <?php endforeach; ?>
  <p class="hint"><?= e(t('supply.stock.hint')) ?></p>
  <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('supply.stock.save')) ?></span></button>
</form>
