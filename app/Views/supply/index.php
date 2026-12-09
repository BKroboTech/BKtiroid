<?php
/** @var array<string, mixed> $o overview from SupplyService */
/** @var string|null $flash */
/** @var string|null $error */
$rx = $o['prescription'];
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('medication.title')) ?></h1>
<?php $active = 'supply'; require __DIR__ . '/../partials/med_tabs.php'; ?>

<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<?php if ($o['items'] === []): ?>
  <p class="alert alert--info"><?= e(t('supply.no_tablets')) ?></p>
<?php else: ?>
  <section aria-labelledby="stock-title">
    <h2 class="visually-hidden" id="stock-title"><?= e(t('supply.stock.title')) ?></h2>
    <div class="stock-grid">
      <?php foreach ($o['items'] as $item): ?>
        <div class="stock-card<?= $item['low'] ? ' stock-card--low' : '' ?><?= !$item['known'] ? ' stock-card--unknown' : '' ?>">
          <p class="stock-card__eyebrow"><?= e(t('supply.stock.strength', ['ug' => $item['ug']])) ?><?= $item['low'] ? ' · ' . e(t('supply.stock.at_limit')) : '' ?></p>
          <?php if ($item['known']): ?>
            <p class="stock-card__count"><?= e((string) $item['count']) ?> <span><?= e(t('supply.stock.tablets')) ?></span></p>
          <?php else: ?>
            <p class="stock-card__count stock-card__count--unknown">–</p>
            <p class="stock-card__line stock-card__missing"><?= e(t('supply.stock.unknown')) ?></p>
          <?php endif; ?>
          <p class="stock-card__line"><?= e(t('supply.stock.limit', ['count' => $item['warn_limit']])) ?></p>
          <?php if ($item['days'] !== null): ?>
            <p class="stock-card__line stock-card__days"><?= e(t('supply.stock.days', ['days' => $item['days']])) ?></p>
          <?php elseif ($item['known'] && $item['daily_use'] <= 0): ?>
            <p class="stock-card__line"><?= e(t('supply.stock.not_in_plan')) ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <a class="text-link" href="/supply/stock"><?= icon('edit') ?><span><?= e(t('supply.stock.edit')) ?></span></a>
  </section>

  <a class="btn btn--accent btn--block btn--tall" href="/supply/add"><?= icon('plus') ?><span><?= e(t('supply.add.title')) ?></span></a>
<?php endif; ?>

<section class="card rx-card" aria-labelledby="rx-title">
  <div class="rx-card__head">
    <div>
      <h2 class="h3" id="rx-title"><?= e(t('supply.prescription.title')) ?></h2>
      <?php if ($rx !== null): ?>
        <p class="muted small"><?= e(t('supply.prescription.range', ['from' => format_date((string) $rx['starts_on']), 'to' => format_date((string) $rx['ends_on'])])) ?></p>
        <?php if (($rx['number'] ?? '') !== ''): ?><p class="muted small"><?= e(t('supply.prescription.number_label', ['number' => (string) $rx['number']])) ?></p><?php endif; ?>
      <?php else: ?>
        <p class="muted small"><?= e(t('supply.prescription.none')) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($rx !== null): ?>
      <?php
        $left = (int) $rx['days_left'];
        $label = $left < 0 ? t('supply.prescription.expired') : ($left === 0 ? t('supply.prescription.last_day') : t('supply.prescription.days_left', ['days' => $left]));
      ?>
      <p class="badge <?= $rx['warn'] ? 'badge--warn' : 'badge--info' ?>"><?= e($label) ?></p>
    <?php endif; ?>
  </div>
  <?php if (($rx['note'] ?? '') !== ''): ?><p class="small"><?= e((string) $rx['note']) ?></p><?php endif; ?>
  <div class="actions">
    <?php if ($rx !== null): ?>
      <a class="btn btn--ghost btn--small" href="/supply/prescription"><?= icon('edit') ?><span><?= e(t('supply.prescription.edit')) ?></span></a>
      <a class="btn btn--ghost btn--small" href="/supply/prescription?new=1"><?= icon('plus') ?><span><?= e(t('supply.prescription.renew')) ?></span></a>
    <?php else: ?>
      <a class="btn btn--ghost btn--small" href="/supply/prescription?new=1"><?= icon('plus') ?><span><?= e(t('supply.prescription.add')) ?></span></a>
    <?php endif; ?>
  </div>
</section>

<section class="card" id="supplies" aria-labelledby="supplies-title">
  <h2 class="h3" id="supplies-title"><?= e(t('supply.list.title')) ?></h2>
  <?php if ($o['supplies'] === []): ?>
    <p class="muted"><?= e(t('supply.list.empty')) ?></p>
  <?php else: ?>
    <ul class="supply-list">
      <?php foreach ($o['supplies'] as $s): ?>
        <li class="supply">
          <div class="supply__text">
            <p class="supply__what"><?= e(t('supply.list.item', ['ug' => (int) $s['dose_ug'], 'count' => (int) $s['quantity']])) ?></p>
            <p class="supply__meta"><?= e(implode(' · ', array_filter([format_date((string) $s['local_date']), (string) $s['local_time'], (string) ($s['pharmacy'] ?? '')], static fn ($v) => $v !== ''))) ?></p>
            <?php if (($s['note'] ?? '') !== ''): ?><p class="supply__meta"><?= e((string) $s['note']) ?></p><?php endif; ?>
          </div>
          <?php if ($s['price'] !== null): ?><p class="supply__price"><?= e(money((string) $s['price'], (string) $s['currency'])) ?></p><?php endif; ?>
          <form method="post" action="/supply/<?= e((string) $s['id']) ?>/delete">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('supply.list.delete', ['item' => t('supply.list.item', ['ug' => (int) $s['dose_ug'], 'count' => (int) $s['quantity']])])) ?>"><?= icon('x') ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="hint"><?= e(t('supply.list.delete_hint')) ?></p>
  <?php endif; ?>
</section>
