<?php
/** @var array<int, array<string, mixed>> $tests */
/** @var array<string, mixed> $values */
/** @var string $today */
/** @var string|null $error */
use App\Services\AttachmentStore;
?>
<a class="back-link" href="/labs"><?= icon('chevron-left') ?><span><?= e(t('nav.labs')) ?></span></a>
<h1 class="h1"><?= e(t('lab.add.title')) ?></h1>
<div class="segmented segmented--2 med-tabs" role="presentation">
  <span class="segmented__item is-active"><?= e(t('lab.add.manual')) ?></span>
  <span class="segmented__item is-soon" aria-disabled="true"><?= e(t('lab.add.from_pdf')) ?></span>
</div>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<form class="card form" method="post" action="/labs/add" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= AttachmentStore::MAX_BYTES ?>">
  <?php $rows = $values['rows']; require __DIR__ . '/../partials/lab_rows.php'; ?>
  <div class="form__row form__row--half">
    <label class="field" for="date">
      <span class="field__label"><?= e(t('lab.date')) ?></span>
      <input class="input" type="date" id="date" name="date" max="<?= e($today) ?>" value="<?= e((string) $values['date']) ?>" required>
    </label>
    <label class="field" for="time">
      <span class="field__label"><?= e(t('lab.time')) ?></span>
      <input class="input" type="time" id="time" name="time" value="<?= e((string) $values['time']) ?>" required>
    </label>
  </div>
  <label class="field" for="laboratory">
    <span class="field__label"><?= e(t('lab.laboratory')) ?></span>
    <input class="input" id="laboratory" name="laboratory" maxlength="120" value="<?= e((string) $values['laboratory']) ?>" placeholder="<?= e(t('lab.laboratory_placeholder')) ?>">
  </label>
  <label class="field" for="note">
    <span class="field__label"><?= e(t('lab.note')) ?></span>
    <input class="input" id="note" name="note" maxlength="255" value="<?= e((string) $values['note']) ?>">
  </label>
  <label class="upload" for="document">
    <?= icon('file', 'icon upload__icon') ?>
    <span class="upload__text">
      <span class="upload__title"><?= e(t('lab.document')) ?></span>
      <span class="upload__hint"><?= e(t('lab.document_hint')) ?></span>
    </span>
    <input class="upload__input" type="file" id="document" name="document" accept="application/pdf,image/jpeg,image/png,image/heic,.heic,.pdf,.jpg,.jpeg,.png">
  </label>
  <button class="btn btn--accent btn--block btn--tall" type="submit"><?= icon('check') ?><span><?= e(t('lab.save')) ?></span></button>
</form>
<script type="module" src="<?= e(asset('js/labs.js')) ?>"></script>
