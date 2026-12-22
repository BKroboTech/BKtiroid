<?php
/** @var array<string, mixed> $d DoctorService::page() */
/** @var list<array<string, mixed>> $shares */
/** @var string|null $shareUrl shown once after creating a link */
/** @var array{from: string, to: string} $report */
/** @var string|null $flash */
/** @var string|null $error */
use App\Services\DoctorService;
use App\Support\I18n;

$shared = false;
$fileUrl = static fn (int $id): string => '/labs/file/' . $id;
$periodUrl = static fn (int $days): string => '/doctor?days=' . $days;
$locale = \App\Support\App::i18n()->locale();
?>
<?php $topTitle = t('nav.doctor'); $topSub = ''; require __DIR__ . '/../partials/topbar.php'; ?>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<?php if ($shareUrl !== null): ?>
  <section class="card share-new" aria-labelledby="share-new-title">
    <h2 class="h3" id="share-new-title"><?= e(t('share.created')) ?></h2>
    <label class="field" for="share-url">
      <span class="field__label"><?= e(t('share.url')) ?></span>
      <input class="input input--mono" id="share-url" value="<?= e($shareUrl) ?>" readonly>
    </label>
    <div class="actions">
      <button class="btn btn--accent" type="button" data-share="#share-url" data-share-title="<?= e(t('share.share_title')) ?>" hidden><?= icon('file') ?><span><?= e(t('share.share')) ?></span></button>
      <button class="btn btn--ghost" type="button" data-copy="#share-url" data-copied="<?= e(t('notify.shortcut.copied')) ?>"><?= icon('file') ?><span><?= e(t('notify.shortcut.copy')) ?></span></button>
    </div>
    <p class="alert alert--warn"><?= e(t('share.once')) ?></p>
  </section>
<?php endif; ?>

<section class="card" aria-labelledby="actions-title">
  <h2 class="h3" id="actions-title"><?= e(t('doctor.actions')) ?></h2>
  <details class="details-inline">
    <summary><?= icon('file') ?> <?= e(t('report.get')) ?></summary>
    <form class="form" method="get" action="/doctor/report">
      <div class="form__row form__row--half">
        <label class="field" for="r_from">
          <span class="field__label"><?= e(t('report.from')) ?></span>
          <input class="input" type="date" id="r_from" name="from" max="<?= e($d['today']) ?>" value="<?= e($report['from']) ?>" required>
        </label>
        <label class="field" for="r_to">
          <span class="field__label"><?= e(t('report.to')) ?></span>
          <input class="input" type="date" id="r_to" name="to" max="<?= e($d['today']) ?>" value="<?= e($report['to']) ?>" required>
        </label>
      </div>
      <label class="field" for="r_lang">
        <span class="field__label"><?= e(t('report.language')) ?></span>
        <select class="select" id="r_lang" name="lang">
          <?php foreach (I18n::LOCALES as $code): ?>
            <option value="<?= e($code) ?>"<?= $code === $locale ? ' selected' : '' ?>><?= e(t('language.' . $code)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn--primary btn--block" type="submit"><?= icon('file') ?><span><?= e(t('report.download')) ?></span></button>
      <p class="hint"><?= e(t('report.hint', ['days' => DoctorService::MAX_REPORT_DAYS])) ?></p>
    </form>
  </details>
  <details class="details-inline"<?= $shares !== [] ? ' open' : '' ?>>
    <summary><?= icon('stethoscope') ?> <?= e(t('share.title')) ?></summary>
    <form class="form" method="post" action="/doctor/share">
      <?= csrf_field() ?>
      <fieldset class="segmented segmented--3 segmented--radio">
        <legend class="field__label"><?= e(t('share.valid_for')) ?></legend>
        <?php foreach (DoctorService::SHARE_DAYS as $days): ?>
          <label class="segmented__item">
            <input type="radio" name="days" value="<?= $days ?>"<?= $days === DoctorService::DEFAULT_SHARE_DAYS ? ' checked' : '' ?>>
            <span><?= e(t('doctor.days', ['days' => $days])) ?></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <button class="btn btn--accent btn--block" type="submit"><?= icon('plus') ?><span><?= e(t('share.create')) ?></span></button>
      <p class="hint"><?= e(t('share.hint')) ?></p>
    </form>
    <?php if ($shares !== []): ?>
      <h3 class="h4"><?= e(t('share.active')) ?></h3>
      <ul class="value-list">
        <?php foreach ($shares as $l): ?>
          <li class="value-row">
            <span class="value-row__text">
              <span class="value-row__name"><?= e(t('share.until', ['date' => format_date($l['expires_local']->format('Y-m-d')), 'time' => $l['expires_local']->format('H:i')])) ?></span>
              <span class="value-row__meta"><?= e((int) $l['open_count'] === 0 ? t('share.never_opened') : t('share.opened', ['count' => (int) $l['open_count'], 'date' => format_date($l['opened_local']->format('Y-m-d'), 'short'), 'time' => $l['opened_local']->format('H:i')])) ?></span>
            </span>
            <form method="post" action="/doctor/share/<?= e((string) $l['id']) ?>/revoke">
              <?= csrf_field() ?>
              <button class="btn btn--danger btn--small" type="submit"><?= e(t('share.revoke')) ?></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </details>
</section>

<?php require __DIR__ . '/../partials/doctor_body.php'; ?>
<p class="hint"><?= e(t('lab.no_advice')) ?></p>
<script type="module" src="<?= e(asset('js/copy.js')) ?>"></script>
