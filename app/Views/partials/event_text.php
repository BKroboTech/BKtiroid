<?php
/**
 * Returns a closure that describes a change event (F23) in one line.
 *
 * @return callable(array<string, mixed>): string
 */
$planLabel = require __DIR__ . '/plan_label.php';

return static function (array $ev) use ($planLabel): string {
    if ($ev['type'] === 'medication') {
        return t('timeline.medication', ['old' => (string) ($ev['old']['name'] ?? ''), 'new' => (string) ($ev['new']['name'] ?? '')]);
    }
    if ($ev['old'] === null) {
        return t('timeline.started_with', ['plan' => $planLabel($ev['new'])]);
    }

    return $planLabel($ev['old']) . ' → ' . $planLabel($ev['new']);
};
