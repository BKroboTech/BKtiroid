<?php
/**
 * Returns a closure that turns a plan summary (DosePlan::summary()) into text:
 * "200 mcg/gün", "Pzt–Cum 200 · Cmt–Paz 150 mcg", "Gün aşırı 200 / 150 mcg".
 *
 * @return callable(array{type: string, targets: array<string, int>}): string
 */
return static function (array $summary): string {
    $targets = $summary['targets'] ?? [];
    switch ($summary['type'] ?? 'daily') {
        case 'weekly':
            $groups = [];
            $start = 1;
            for ($d = 1; $d <= 7; $d++) {
                $value = (int) ($targets[(string) $d] ?? 0);
                $nextValue = $d < 7 ? (int) ($targets[(string) ($d + 1)] ?? 0) : null;
                if ($nextValue !== $value) {
                    $days = $start === $d
                        ? t('date.weekday_short.' . $d)
                        : t('date.weekday_short.' . $start) . '–' . t('date.weekday_short.' . $d);
                    $groups[] = $days . ' ' . $value;
                    $start = $d + 1;
                }
            }
            if (count($groups) === 1) {
                return t('plan.label.daily', ['value' => (int) ($targets['1'] ?? 0)]);
            }

            return t('dose.mcg', ['value' => implode(' · ', $groups)]);
        case 'alternate':
            return t('plan.label.alternate', ['a' => (int) ($targets['a'] ?? 0), 'b' => (int) ($targets['b'] ?? 0)]);
        default:
            return t('plan.label.daily', ['value' => (int) ($targets['all'] ?? 0)]);
    }
};
