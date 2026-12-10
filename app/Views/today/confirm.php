<?php
/** @var array<string, mixed> $result */
/** @var int $strength_id */
/** @var string $action */
/** @var string $time */
/** @var string $cancel */
$ug = (int) $result['strength']['strength_ug'];
?>
<section class="card confirm" role="alertdialog" aria-labelledby="confirm-title" aria-describedby="confirm-text">
  <span class="confirm__icon" aria-hidden="true"><?= icon('alert') ?></span>
  <h1 class="h2" id="confirm-title"><?= e(t('today.confirm.title')) ?></h1>
  <div id="confirm-text">
    <?php if (in_array('duplicate', $result['reasons'], true)): ?>
      <p><?= e(t('today.confirm.duplicate', ['time' => (string) $result['last_time']])) ?></p>
    <?php endif; ?>
    <?php if (in_array('over_target', $result['reasons'], true)): ?>
      <p class="alert alert--warn"><?= e(t('today.confirm.over_target', ['total' => mcg((int) $result['new_total']), 'target' => mcg((int) $result['target_ug'])])) ?></p>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= e($action) ?>" class="actions actions--stack">
    <?= csrf_field() ?>
    <input type="hidden" name="strength_id" value="<?= e((string) $strength_id) ?>">
    <input type="hidden" name="confirm" value="1">
    <?php if ($time !== ''): ?><input type="hidden" name="time" value="<?= e($time) ?>"><?php endif; ?>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('today.confirm.yes', ['dose' => mcg($ug)])) ?></button>
    <a class="btn btn--ghost btn--block" href="<?= e($cancel) ?>"><?= e(t('today.confirm.no')) ?></a>
  </form>
</section>
