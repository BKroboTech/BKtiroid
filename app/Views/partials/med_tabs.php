<?php
/** @var string $active 'dose' or 'supply' */
?>
<nav class="segmented segmented--2 med-tabs" aria-label="<?= e(t('medication.title')) ?>">
  <a class="segmented__item<?= $active === 'dose' ? ' is-active' : '' ?>" href="/medication"<?= $active === 'dose' ? ' aria-current="page"' : '' ?>><?= e(t('medication.tab.dose')) ?></a>
  <a class="segmented__item<?= $active === 'supply' ? ' is-active' : '' ?>" href="/supply"<?= $active === 'supply' ? ' aria-current="page"' : '' ?>><?= e(t('supply.title')) ?></a>
</nav>
