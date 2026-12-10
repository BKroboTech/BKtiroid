<?php
/**
 * Result rows + "add another value" (F14). Rows after the first stay hidden until
 * needed (labs.js reveals them); without JavaScript one row is shown and more values
 * can be added on the session page.
 *
 * @var array<int, array<string, mixed>> $tests
 * @var list<array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string}> $rows
 */
use App\Services\LabService;

$fmt = static fn (?float $v): string => $v === null ? '' : num($v, 4);
$data = [];
foreach ($tests as $t) {
    $data[$t['id']] = ['units' => array_keys($t['units']), 'unit' => $t['unit'], 'low' => $fmt($t['ref_low']), 'high' => $fmt($t['ref_high'])];
}
$empty = ['test_id' => '', 'value' => '', 'unit' => '', 'ref_low' => '', 'ref_high' => ''];
?>
<div class="lab-rows" data-lab-rows data-tests="<?= e((string) json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
  <?php for ($i = 0; $i < LabService::MAX_ROWS; $i++): ?>
    <?php
      $row = $rows[$i] ?? $empty;
      $hidden = $i > 0 && trim($row['value']) === '';
      require __DIR__ . '/lab_row.php';
    ?>
  <?php endfor; ?>
  <p class="hint" id="value-hint"><?= e(t('lab.value_hint')) ?></p>
  <button class="btn btn--ghost btn--small" type="button" data-add-row hidden><?= icon('plus') ?><span><?= e(t('lab.add_row')) ?></span></button>
</div>
