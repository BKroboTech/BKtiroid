<?php
/**
 * Returns a tablet composition label such as "150 + 50 mcg" or "2 × 100 mcg"
 * (without the unit when $withUnit is false).
 *
 * @param list<array{ug: int, qty: int}> $tablets
 */
return static function (array $tablets, bool $withUnit = true): string {
    $parts = [];
    foreach ($tablets as $t) {
        $parts[] = $t['qty'] > 1 ? t('dose.times', ['qty' => $t['qty'], 'value' => $t['ug']]) : (string) $t['ug'];
    }

    if ($parts === []) {
        return '';
    }

    return $withUnit ? t('dose.mcg', ['value' => implode(' + ', $parts)]) : implode(' + ', $parts);
};
