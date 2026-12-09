<?php
/** @var array{url: string, locale: string, timezone: string, database: string, email: string, mail: string, push: bool} $summary */
/** @var int $step */
$rows = [
    'install.app.url' => $summary['url'],
    'install.app.locale' => strtoupper($summary['locale']),
    'install.app.timezone' => $summary['timezone'],
    'install.db.database' => $summary['database'],
    'auth.field.email' => $summary['email'],
    'install.mail.transport' => $summary['mail'],
    'install.step6.title' => $summary['push'] ? t('common.yes') : t('common.no'),
];
?>
<ul class="checklist">
  <?php foreach ($rows as $labelKey => $value): ?>
    <li class="checklist__item is-ok">
      <span class="checklist__status"><?= icon('check') ?></span>
      <span>
        <span class="checklist__label"><?= e(t($labelKey)) ?></span>
        <span class="checklist__detail"><?= e($value) ?></span>
      </span>
    </li>
  <?php endforeach; ?>
</ul>
<p class="hint"><?= e(t('install.finish.help')) ?></p>
<form method="post" action="/install/8" class="form">
  <?= csrf_field() ?>
  <?php $submitLabel = t('install.finish.submit'); require __DIR__ . '/_nav.php'; ?>
</form>
