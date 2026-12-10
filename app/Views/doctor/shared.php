<?php
/** @var array<string, mixed> $d DoctorService::page() */
/** @var string $token */
/** @var \DateTimeImmutable $expires local */
$shared = true;
$fileUrl = static fn (int $id): string => '/s/' . $token . '/file/' . $id;
$periodUrl = static fn (int $days): string => '/s/' . $token . '?days=' . $days;
?>
<header class="shared-head">
  <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
  <div>
    <p class="shared-head__brand"><span class="brand__bk">BK</span>tiroid · <?= e(t('app.tagline')) ?></p>
    <h1 class="h2"><?= e(t('share.view_title')) ?></h1>
    <p class="muted small"><?= e(t('share.view_note', ['date' => format_date($expires->format('Y-m-d')), 'time' => $expires->format('H:i')])) ?></p>
  </div>
</header>
<?php require __DIR__ . '/../partials/doctor_body.php'; ?>
<footer class="footer">
  <p class="small muted"><?= e(t('app.name')) ?> · <?= e(t('app.byline')) ?></p>
  <p class="small muted"><?= e(t('app.disclaimer')) ?> <?= e(t('lab.no_advice')) ?></p>
</footer>
