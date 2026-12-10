<?php
/** @var string|null $nav */
$active = $nav ?? '';
?>
<nav class="tabbar" aria-label="<?= e(t('nav.label')) ?>">
  <a class="tabbar__item<?= $active === 'today' ? ' is-active' : '' ?>" href="/"<?= $active === 'today' ? ' aria-current="page"' : '' ?>><?= icon('home') ?><span><?= e(t('nav.today')) ?></span></a>
  <a class="tabbar__item<?= $active === 'calendar' ? ' is-active' : '' ?>" href="/calendar"<?= $active === 'calendar' ? ' aria-current="page"' : '' ?>><?= icon('calendar') ?><span><?= e(t('nav.calendar')) ?></span></a>
  <a class="tabbar__add" href="/#add" aria-label="<?= e(t('nav.quick_add')) ?>"><?= icon('plus') ?></a>
  <a class="tabbar__item<?= $active === 'labs' ? ' is-active' : '' ?>" href="/labs"<?= $active === 'labs' ? ' aria-current="page"' : '' ?>><?= icon('chart') ?><span><?= e(t('nav.labs')) ?></span></a>
  <a class="tabbar__item<?= $active === 'doctor' ? ' is-active' : '' ?>" href="/doctor"<?= $active === 'doctor' ? ' aria-current="page"' : '' ?>><?= icon('stethoscope') ?><span><?= e(t('nav.doctor')) ?></span></a>
</nav>
