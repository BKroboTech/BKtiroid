<?php
/**
 * One result row of the lab form (F14).
 *
 * @var int $i
 * @var array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string} $row
 * @var array<int, array<string, mixed>> $tests
 * @var bool $hidden
 */
$selectedId = (int) $row['test_id'];
$current = $tests[$selectedId] ?? (array_values($tests)[0] ?? null);
$fmt = static fn (?float $v): string => $v === null ? '' : num($v, 4);
$low = $row['ref_low'] !== '' || $row['value'] !== '' ? $row['ref_low'] : $fmt($current['ref_low'] ?? null);
$high = $row['ref_high'] !== '' || $row['value'] !== '' ? $row['ref_high'] : $fmt($current['ref_high'] ?? null);
?>
<fieldset class="lab-row" data-lab-row<?= $hidden ? ' hidden' : '' ?>>
  <legend class="lab-row__title"><?= e(t('lab.row', ['n' => $i + 1])) ?></legend>
  <label class="field" for="test_id_<?= $i ?>">
    <span class="field__label"><?= e(t('lab.test')) ?></span>
    <select class="select" id="test_id_<?= $i ?>" name="test_id_<?= $i ?>" data-test-select>
      <?php foreach ($tests as $t): ?>
        <option value="<?= e((string) $t['id']) ?>"<?= $current !== null && $t['id'] === $current['id'] ? ' selected' : '' ?>><?= e(lab_name($t)) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="form__row form__row--half">
    <label class="field" for="value_<?= $i ?>">
      <span class="field__label"><?= e(t('lab.value')) ?></span>
      <input class="input" id="value_<?= $i ?>" name="value_<?= $i ?>" inputmode="decimal" maxlength="20" autocomplete="off" value="<?= e($row['value']) ?>" placeholder="<?= e(t('lab.value_placeholder')) ?>"<?= $i === 0 ? ' aria-describedby="value-hint"' : '' ?>>
    </label>
    <label class="field" for="unit_<?= $i ?>">
      <span class="field__label"><?= e(t('lab.unit')) ?></span>
      <select class="select" id="unit_<?= $i ?>" name="unit_<?= $i ?>" data-unit-select>
        <?php foreach (array_keys($current['units'] ?? []) as $u): ?>
          <option value="<?= e($u) ?>"<?= $row['unit'] === $u ? ' selected' : '' ?>><?= e($u) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="form__row form__row--half">
    <label class="field" for="ref_low_<?= $i ?>">
      <span class="field__label"><?= e(t('lab.ref_low')) ?></span>
      <input class="input" id="ref_low_<?= $i ?>" name="ref_low_<?= $i ?>" inputmode="decimal" maxlength="16" autocomplete="off" value="<?= e($low) ?>" data-ref-low>
    </label>
    <label class="field" for="ref_high_<?= $i ?>">
      <span class="field__label"><?= e(t('lab.ref_high')) ?></span>
      <input class="input" id="ref_high_<?= $i ?>" name="ref_high_<?= $i ?>" inputmode="decimal" maxlength="16" autocomplete="off" value="<?= e($high) ?>" data-ref-high>
    </label>
  </div>
</fieldset>
