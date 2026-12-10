<?php
/** @var array<string, mixed> $status MonthlyBackup::status() */
/** @var list<array<string, mixed>> $safety */
/** @var array<string, mixed>|null $lastExport */
/** @var string|null $flash */
/** @var string|null $flashParams JSON */
/** @var string|null $error */
use App\Services\MonthlyBackup;

$params = $flashParams !== null ? (array) json_decode($flashParams, true) : [];
$stamp = static fn (\DateTimeImmutable $d): string => format_date($d->format('Y-m-d'), 'short') . ' ' . $d->format('H:i');
$size = static fn (int $bytes): string => $bytes >= 1048576 ? num($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
$ready = $status['aes'] && $status['has_password'];
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('backup.title')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash, $params)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="card" aria-labelledby="monthly-title">
  <h2 class="h3" id="monthly-title"><?= e(t('backup.monthly.title')) ?></h2>
  <p class="muted"><?= e(t('backup.monthly.text')) ?></p>
  <?php if (!$status['aes']): ?>
    <p class="alert alert--warn"><?= e(t($status['zip'] ? 'backup.monthly.no_aes' : 'backup.error.no_zip')) ?></p>
  <?php elseif (!$status['key']): ?>
    <p class="alert alert--warn"><?= e(t('backup.error.app_key')) ?></p>
  <?php elseif (!$status['has_password']): ?>
    <p class="alert alert--warn"><?= e(t('backup.monthly.need_password')) ?></p>
  <?php endif; ?>

  <form class="form" method="post" action="/settings/backup/monthly">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="toggle">
    <label class="check">
      <input type="checkbox" name="enabled" value="1"<?= $status['enabled'] ? ' checked' : '' ?>>
      <span><?= e(t('backup.monthly.enabled')) ?></span>
    </label>
    <button class="btn btn--primary" type="submit"><?= icon('check') ?><span><?= e(t('common.save')) ?></span></button>
  </form>

  <?php if ($status['last'] !== null): ?>
    <p class="small muted"><?= e($status['last']['status'] === 'ok'
        ? t('backup.monthly.last_ok', ['when' => $stamp($status['last']['local'])])
        : t('backup.monthly.last_failed', ['when' => $stamp($status['last']['local'])])) ?></p>
  <?php endif; ?>

  <details class="details-inline"<?= !$status['has_password'] && $status['aes'] && $status['key'] ? ' open' : '' ?>>
    <summary><?= icon('lock') ?> <?= e(t($status['has_password'] ? 'backup.password.change' : 'backup.password.set')) ?></summary>
    <form class="form" method="post" action="/settings/backup/monthly">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <label class="field" for="bp1">
        <span class="field__label"><?= e(t('backup.password.label')) ?></span>
        <input class="input" type="password" id="bp1" name="password" minlength="<?= MonthlyBackup::MIN_PASSWORD ?>" autocomplete="new-password" required>
      </label>
      <label class="field" for="bp2">
        <span class="field__label"><?= e(t('backup.password.confirm')) ?></span>
        <input class="input" type="password" id="bp2" name="password_confirm" minlength="<?= MonthlyBackup::MIN_PASSWORD ?>" autocomplete="new-password" required>
      </label>
      <button class="btn btn--primary btn--block" type="submit"><?= icon('lock') ?><span><?= e(t('backup.password.save')) ?></span></button>
      <p class="hint"><?= e(t('backup.password.hint', ['min' => MonthlyBackup::MIN_PASSWORD])) ?></p>
    </form>
    <?php if ($status['has_password']): ?>
      <form method="post" action="/settings/backup/monthly">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear_password">
        <button class="btn btn--ghost btn--small" type="submit"><?= e(t('backup.password.clear')) ?></button>
      </form>
    <?php endif; ?>
  </details>

  <?php if ($ready): ?>
    <form method="post" action="/settings/backup/monthly">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send">
      <button class="btn btn--ghost" type="submit"><?= icon('bell') ?><span><?= e(t('backup.monthly.send_now', ['month' => t('date.month.' . (int) substr((string) $status['month'], 5, 2))])) ?></span></button>
    </form>
  <?php endif; ?>
  <p class="hint"><?= e(t('backup.monthly.open_hint')) ?></p>
</section>

<section class="card" aria-labelledby="export-title">
  <h2 class="h3" id="export-title"><?= e(t('backup.export.title')) ?></h2>
  <p class="muted"><?= e(t('backup.export.text')) ?></p>
  <div class="actions">
    <form method="post" action="/settings/backup/export">
      <?= csrf_field() ?>
      <button class="btn btn--primary" type="submit"><?= icon('download') ?><span><?= e(t('backup.export.full')) ?></span></button>
    </form>
    <form method="post" action="/settings/backup/csv">
      <?= csrf_field() ?>
      <button class="btn btn--ghost" type="submit"><?= icon('download') ?><span><?= e(t('backup.export.csv')) ?></span></button>
    </form>
  </div>
  <p class="hint"><?= e(t('backup.export.hint')) ?></p>
  <p class="hint"><?= e(t('backup.export.csv_hint')) ?></p>
</section>

<section class="card" aria-labelledby="import-title">
  <h2 class="h3" id="import-title"><?= e(t('backup.import.title')) ?></h2>
  <p class="alert alert--warn"><?= e(t('backup.import.warning')) ?></p>
  <form class="form" method="post" action="/settings/backup/import" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="field" for="backup_file">
      <span class="field__label"><?= e(t('backup.import.file')) ?></span>
      <input class="input" type="file" id="backup_file" name="backup" accept=".zip,application/zip" required>
    </label>
    <label class="field" for="backup_pw">
      <span class="field__label"><?= e(t('backup.import.password')) ?></span>
      <input class="input" type="password" id="backup_pw" name="password" autocomplete="off" aria-describedby="backup-pw-hint">
      <span class="hint" id="backup-pw-hint"><?= e(t('backup.import.password_hint')) ?></span>
    </label>
    <label class="check">
      <input type="checkbox" name="confirm" value="1" required>
      <span><?= e(t('backup.import.confirm')) ?></span>
    </label>
    <button class="btn btn--danger btn--block" type="submit"><?= icon('upload') ?><span><?= e(t('backup.import.submit')) ?></span></button>
  </form>
  <?php if ($safety !== []): ?>
    <h3 class="h4"><?= e(t('backup.safety.title')) ?></h3>
    <p class="hint"><?= e(t('backup.safety.hint')) ?></p>
    <ul class="value-list">
      <?php foreach ($safety as $f): ?>
        <li class="value-row">
          <?= icon('archive') ?>
          <span class="value-row__text">
            <span class="value-row__name"><?= e($stamp($f['local'])) ?></span>
            <span class="value-row__meta"><?= e(t('backup.safety.reason.' . (preg_match('/-(restore|update)-/', $f['name'], $m) ? $m[1] : 'other'))) ?> · <?= e($size($f['size'])) ?></span>
          </span>
          <a class="text-link" href="/settings/backup/safety/<?= e($f['name']) ?>"><?= icon('download') ?><span><?= e(t('backup.safety.download')) ?></span></a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
