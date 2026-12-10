<?php
/** @var array<string, mixed> $d LabService::session() */
/** @var string $today */
/** @var string|null $flash */
/** @var string|null $error */
use App\Services\AttachmentStore;

$s = $d['session'];
?>
<a class="back-link" href="/labs"><?= icon('chevron-left') ?><span><?= e(t('nav.labs')) ?></span></a>
<header class="page-head">
  <div>
    <h1 class="h2"><?= e(format_date((string) $s['local']['date'])) ?></h1>
    <p class="muted small page-head__sub"><?= e(implode(' · ', array_filter([(string) $s['local']['time'], (string) ($s['laboratory'] ?? '')], static fn ($v) => $v !== ''))) ?></p>
  </div>
</header>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>
<?php if (($s['note'] ?? '') !== ''): ?><p class="small"><?= e((string) $s['note']) ?></p><?php endif; ?>

<section class="card" aria-labelledby="results-title">
  <h2 class="h3" id="results-title"><?= e(t('lab.session.results')) ?></h2>
  <?php if ($d['results'] === []): ?>
    <p class="muted"><?= e(t('lab.session.no_results')) ?></p>
  <?php else: ?>
    <ul class="value-list">
      <?php foreach ($d['results'] as $r): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e(lab_name($r['test'])) ?></span>
            <?php if ($r['ref_display'] !== null): ?><span class="value-row__meta"><?= e(t('lab.ref', ['range' => $r['ref_display']])) ?></span><?php endif; ?>
          </span>
          <span class="value-row__value<?= $r['out'] ? ' is-out' : '' ?>"><?= e($r['display']) ?> <span><?= e($r['unit']) ?></span><?php if ($r['out']): ?><span class="visually-hidden"> · <?= e(t('lab.out_of_range')) ?></span><?php endif; ?></span>
          <form method="post" action="/labs/result/<?= e((string) $r['id']) ?>/delete">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('lab.session.delete_result', ['name' => lab_name($r['test'])])) ?>"><?= icon('x') ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="card" aria-labelledby="files-title">
  <h2 class="h3" id="files-title"><?= e(t('lab.documents')) ?></h2>
  <?php if ($d['attachments'] !== []): ?>
    <ul class="value-list">
      <?php foreach ($d['attachments'] as $a): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e((string) $a['original_name']) ?></span>
            <span class="value-row__meta"><?= e($a['mime'] === 'application/pdf' ? 'PDF' : t('lab.photo')) ?> · <?= e(t('lab.size_kb', ['kb' => max(1, (int) round((int) $a['size'] / 1024))])) ?></span>
          </span>
          <a class="text-link" href="/labs/file/<?= e((string) $a['id']) ?>" target="_blank" rel="noopener"><?= icon('file') ?><span><?= e(t('lab.open')) ?></span></a>
          <form method="post" action="/labs/file/<?= e((string) $a['id']) ?>/delete">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('lab.session.delete_file', ['name' => (string) $a['original_name']])) ?>"><?= icon('x') ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form class="form" method="post" action="/labs/session/<?= e((string) $s['id']) ?>/files" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= AttachmentStore::MAX_BYTES ?>">
    <label class="upload" for="document">
      <?= icon('file', 'icon upload__icon') ?>
      <span class="upload__text">
        <span class="upload__title"><?= e(t('lab.document')) ?></span>
        <span class="upload__hint"><?= e(t('lab.document_hint')) ?></span>
      </span>
      <input class="upload__input" type="file" id="document" name="document" accept="application/pdf,image/jpeg,image/png,image/heic,.heic,.pdf,.jpg,.jpeg,.png" required>
    </label>
    <button class="btn btn--ghost" type="submit"><?= icon('plus') ?><span><?= e(t('lab.session.upload')) ?></span></button>
  </form>
</section>

<details class="card details-card">
  <summary class="h3"><?= e(t('lab.session.add_values')) ?></summary>
  <form class="form" method="post" action="/labs/session/<?= e((string) $s['id']) ?>/results">
    <?= csrf_field() ?>
    <?php $tests = $d['tests']; $rows = []; require __DIR__ . '/../partials/lab_rows.php'; ?>
    <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('lab.save')) ?></span></button>
  </form>
</details>

<details class="card details-card">
  <summary class="h3"><?= e(t('lab.session.edit')) ?></summary>
  <form class="form" method="post" action="/labs/session/<?= e((string) $s['id']) ?>">
    <?= csrf_field() ?>
    <div class="form__row form__row--half">
      <label class="field" for="date">
        <span class="field__label"><?= e(t('lab.date')) ?></span>
        <input class="input" type="date" id="date" name="date" max="<?= e($today) ?>" value="<?= e((string) $s['local']['date']) ?>" required>
      </label>
      <label class="field" for="time">
        <span class="field__label"><?= e(t('lab.time')) ?></span>
        <input class="input" type="time" id="time" name="time" value="<?= e((string) $s['local']['time']) ?>" required>
      </label>
    </div>
    <label class="field" for="laboratory">
      <span class="field__label"><?= e(t('lab.laboratory')) ?></span>
      <input class="input" id="laboratory" name="laboratory" maxlength="120" value="<?= e((string) ($s['laboratory'] ?? '')) ?>">
    </label>
    <label class="field" for="note">
      <span class="field__label"><?= e(t('lab.note')) ?></span>
      <input class="input" id="note" name="note" maxlength="255" value="<?= e((string) ($s['note'] ?? '')) ?>">
    </label>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('check') ?><span><?= e(t('lab.session.save')) ?></span></button>
  </form>
  <form class="form" method="post" action="/labs/session/<?= e((string) $s['id']) ?>/delete">
    <?= csrf_field() ?>
    <p class="hint"><?= e(t('lab.session.delete_hint')) ?></p>
    <button class="btn btn--danger btn--block" type="submit"><?= icon('x') ?><span><?= e(t('lab.session.delete')) ?></span></button>
  </form>
</details>
<script type="module" src="<?= e(asset('js/labs.js')) ?>"></script>
