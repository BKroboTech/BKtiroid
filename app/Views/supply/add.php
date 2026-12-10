<?php
/** @var list<array<string, mixed>> $items */
/** @var array<string, mixed> $values */
/** @var string $today */
/** @var list<string> $pharmacies */
/** @var string|null $error */
use App\Services\SupplyService;
?>
<a class="back-link" href="/supply"><?= icon('chevron-left') ?><span><?= e(t('supply.title')) ?></span></a>
<h1 class="h1"><?= e(t('supply.add.title')) ?></h1>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<form class="card form" method="post" action="/supply/add">
  <?= csrf_field() ?>
  <div class="form__row form__row--2">
    <label class="field" for="strength_id">
      <span class="field__label"><?= e(t('supply.add.strength')) ?></span>
      <select class="select" id="strength_id" name="strength_id" required>
        <?php foreach ($items as $item): ?>
          <option value="<?= e((string) $item['strength_id']) ?>"<?= (int) $values['strength_id'] === (int) $item['strength_id'] ? ' selected' : '' ?>><?= e(mcg((int) $item['ug'])) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field" for="quantity">
      <span class="field__label"><?= e(t('supply.add.quantity')) ?></span>
      <input class="input" type="number" id="quantity" name="quantity" min="1" max="<?= e((string) SupplyService::MAX_QUANTITY) ?>" step="1" inputmode="numeric" value="<?= e((string) $values['quantity']) ?>" placeholder="<?= e(t('supply.add.quantity_placeholder')) ?>" required>
    </label>
  </div>
  <div class="form__row form__row--2">
    <label class="field" for="date">
      <span class="field__label"><?= e(t('supply.add.date')) ?></span>
      <input class="input" type="date" id="date" name="date" max="<?= e($today) ?>" value="<?= e((string) $values['date']) ?>" required>
    </label>
    <label class="field" for="time">
      <span class="field__label"><?= e(t('supply.add.time')) ?></span>
      <input class="input" type="time" id="time" name="time" value="<?= e((string) $values['time']) ?>" required>
    </label>
  </div>
  <label class="field" for="pharmacy">
    <span class="field__label"><?= e(t('supply.add.pharmacy')) ?></span>
    <input class="input" id="pharmacy" name="pharmacy" maxlength="120" list="pharmacy-list" autocomplete="off" value="<?= e((string) $values['pharmacy']) ?>" placeholder="<?= e(t('supply.add.pharmacy_placeholder')) ?>">
    <datalist id="pharmacy-list">
      <?php foreach ($pharmacies as $name): ?><option value="<?= e($name) ?>"></option><?php endforeach; ?>
    </datalist>
  </label>
  <div class="form__row form__row--price">
    <label class="field" for="price">
      <span class="field__label"><?= e(t('supply.add.price')) ?></span>
      <input class="input" id="price" name="price" inputmode="decimal" maxlength="14" value="<?= e((string) $values['price']) ?>" placeholder="<?= e(t('supply.add.price_placeholder')) ?>">
    </label>
    <label class="field" for="currency">
      <span class="field__label"><?= e(t('supply.add.currency')) ?></span>
      <select class="select" id="currency" name="currency">
        <?php foreach (SupplyService::CURRENCIES as $c): ?>
          <option value="<?= e($c) ?>"<?= $values['currency'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <label class="field" for="note">
    <span class="field__label"><?= e(t('supply.add.note')) ?></span>
    <input class="input" id="note" name="note" maxlength="255" value="<?= e((string) $values['note']) ?>">
  </label>
  <p class="hint"><?= e(t('supply.add.hint')) ?></p>
  <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('supply.add.save')) ?></span></button>
</form>
