<?php
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $state */
/** @var string|null $error */
$tz = (string) $user['timezone'];
?>
<a class="back-link" href="/"><?= icon('chevron-left') ?><span><?= e(t('nav.today')) ?></span></a>
<section class="card">
  <h1 class="h2"><?= e(t('today.time.title')) ?></h1>
  <p class="muted"><?= e(t('today.time.intro')) ?></p>
  <?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>
  <form class="form" method="post" action="/dose/time">
    <?= csrf_field() ?>
    <?php foreach ($state['entries'] as $entry): ?>
      <?php $id = (int) $entry['id']; ?>
      <label class="field field--inline" for="time_<?= $id ?>">
        <span class="field__label"><?= e((string) ($state['medication']['name'] ?? '')) ?> <?= e(mcg((int) $entry['dose_ug'])) ?></span>
        <input class="input input--time" type="time" id="time_<?= $id ?>" name="time_<?= $id ?>" required
               max="<?= e($state['now']->format('H:i')) ?>"
               value="<?= e(\App\Support\LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i')) ?>">
      </label>
    <?php endforeach; ?>
    <div class="actions">
      <button class="btn btn--accent" type="submit"><?= icon('check') ?><span><?= e(t('common.save')) ?></span></button>
      <a class="btn btn--ghost" href="/"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</section>
