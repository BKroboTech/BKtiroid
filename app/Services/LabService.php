<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AttachmentRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\LabRepository;
use App\Repositories\LabTestRepository;
use App\Repositories\WeightRepository;
use App\Support\Database;
use App\Support\LocalTime;

/**
 * Lab results (F14–F18) and weight (F19).
 */
final class LabService
{
    public const WEIGHT = 'weight';
    public const MAX_ROWS = 8;

    public function __construct(
        private LabTestRepository $tests,
        private LabRepository $labs,
        private AttachmentRepository $attachments,
        private WeightRepository $weights,
        private DosePlanRepository $plans,
        private LabCatalog $catalog,
        private AttachmentStore $store,
        private ?string $utcNow = null,
    ) {
    }

    /**
     * The user's tests (catalog ones created on first use) with their units.
     *
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>> id => test
     */
    public function tests(array $user): array
    {
        $uid = (int) $user['id'];
        $this->tests->ensureCatalog($uid, array_values($this->catalog->all()));
        $out = [];
        foreach ($this->tests->all($uid) as $row) {
            $out[(int) $row['id']] = $this->describe($row);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row a lab_tests row
     * @return array<string, mixed>
     */
    private function describe(array $row): array
    {
        $entry = $row['code'] !== null ? $this->catalog->find((string) $row['code']) : null;

        return [
            'id' => (int) $row['id'],
            'code' => $row['code'] !== null ? (string) $row['code'] : null,
            'name' => $row['name'] !== null ? (string) $row['name'] : null,
            'unit' => $entry['unit'] ?? (string) $row['unit'],
            'units' => $entry['units'] ?? [(string) $row['unit'] => 1.0],
            'decimals' => $entry['decimals'] ?? 2,
            'ref_low' => $row['ref_low'] !== null ? (float) $row['ref_low'] : null,
            'ref_high' => $row['ref_high'] !== null ? (float) $row['ref_high'] : null,
            'visible' => (int) $row['visible'] === 1,
            'custom' => $row['code'] === null,
        ];
    }

    /**
     * Everything the "Tahliller" screen shows for the selected test (or weight).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function page(array $user, ?string $selector): array
    {
        $uid = (int) $user['id'];
        $tests = $this->tests($user);
        $withData = $this->labs->testIdsWithResults($uid);
        $visible = array_values(array_filter($tests, static fn (array $t): bool => $t['visible']));

        $selected = null;
        if ($selector !== self::WEIGHT) {
            $id = ctype_digit((string) $selector) ? (int) $selector : 0;
            $selected = isset($tests[$id]) ? $tests[$id] : null;
            if ($selected === null) {
                foreach ($visible as $t) {
                    if (in_array($t['id'], $withData, true)) {
                        $selected = $t;
                        break;
                    }
                }
                $selected ??= $visible[0] ?? null;
            }
        }

        $series = $selected !== null ? $this->series($user, $selected) : $this->weightSeries($user);
        $latest = [];
        foreach ($this->labs->latestPerTest($uid) as $row) {
            $test = $tests[(int) $row['test_id']] ?? null;
            if ($test !== null && $test['visible']) {
                $latest[] = $this->present($user, $row, $test);
            }
        }

        return [
            'tests' => $visible,
            'selected' => $selected,
            'weight' => $selected === null,
            'series' => $series,
            'latest' => $latest,
            'documents' => array_map(fn (array $a): array => $a + ['local' => $this->local($user, (string) $a['taken_at'])], $this->attachments->recent($uid)),
            'sessions' => array_map(fn (array $s): array => $s + ['local' => $this->local($user, (string) $s['taken_at'])], $this->labs->sessions($uid, 20)),
        ];
    }

    /**
     * A test's results as a chart series in its preferred unit, with the dose strip.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $test
     * @return array<string, mixed>
     */
    private function series(array $user, array $test): array
    {
        $uid = (int) $user['id'];
        $rows = [];
        $points = [];
        foreach ($this->labs->resultsForTest($uid, $test['id']) as $row) {
            $r = $this->present($user, $row, $test);
            $rows[] = $r;
            if ($r['normalized'] !== null) {
                $points[] = ['date' => $r['date'], 'value' => $r['normalized'], 'out' => $r['out'], 'label' => $r['display']];
            }
        }
        $last = $rows === [] ? null : $rows[count($rows) - 1];
        $band = null;
        if ($last !== null && ($last['ref_low_normalized'] !== null || $last['ref_high_normalized'] !== null)) {
            $band = [$last['ref_low_normalized'], $last['ref_high_normalized']];
        }

        return $this->withChart($user, $points, $band) + ['rows' => array_reverse($rows), 'last' => $last, 'unit' => $test['unit'], 'decimals' => $test['decimals']];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function weightSeries(array $user): array
    {
        $rows = [];
        $points = [];
        foreach ($this->weights->all((int) $user['id']) as $w) {
            $local = $this->local($user, (string) $w['measured_at']);
            $rows[] = ['id' => (int) $w['id'], 'kg' => (float) $w['kg'], 'note' => $w['note'], 'date' => $local['date'], 'time' => $local['time']];
            $points[] = ['date' => $local['date'], 'value' => (float) $w['kg']];
        }

        return $this->withChart($user, $points, null) + ['rows' => array_reverse($rows), 'last' => $rows === [] ? null : $rows[count($rows) - 1], 'unit' => 'kg', 'decimals' => 1];
    }

    /**
     * @param list<array{date: string, value: float, out?: bool, label?: string}> $points
     * @param array{0: float|null, 1: float|null}|null $band
     * @return array{chart: array<string, mixed>|null, strip: list<array<string, mixed>>}
     */
    private function withChart(array $user, array $points, ?array $band): array
    {
        $chart = LabChart::build($points, $band);
        $strip = $chart === null ? [] : LabChart::doseStrip($this->plans->all((int) $user['id']), $chart['from'], $chart['to']);

        return ['chart' => $chart, 'strip' => $strip];
    }

    /**
     * A result row ready for display, with values in the preferred unit for charts.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $row lab_results joined with the session time
     * @param array<string, mixed> $test
     * @return array<string, mixed>
     */
    public function present(array $user, array $row, array $test): array
    {
        $value = (float) $row['value'];
        $low = $row['ref_low'] !== null ? (float) $row['ref_low'] : null;
        $high = $row['ref_high'] !== null ? (float) $row['ref_high'] : null;
        $unit = (string) $row['unit'];
        $local = isset($row['taken_at']) ? $this->local($user, (string) $row['taken_at']) : ['date' => '', 'time' => ''];
        $sep = t('number.decimal');
        $decimals = 4; // show the value as entered (stored with 4 decimals)
        $display = ($row['comparator'] !== '=' ? $row['comparator'] . ' ' : '') . LabRules::format($value, $decimals, $sep);

        return [
            'id' => (int) $row['id'],
            'session_id' => (int) $row['session_id'],
            'test_id' => (int) $row['test_id'],
            'test' => $test,
            'comparator' => (string) $row['comparator'],
            'value' => $value,
            'unit' => $unit,
            'display' => $display,
            'normalized' => $row['value_normalized'] !== null ? (float) $row['value_normalized'] : null,
            'ref_low' => $low,
            'ref_high' => $high,
            'ref_display' => $low === null && $high === null ? null
                : ($low !== null ? LabRules::format($low, $decimals, $sep) : '…') . ' – ' . ($high !== null ? LabRules::format($high, $decimals, $sep) : '…'),
            'ref_low_normalized' => $low !== null ? LabRules::normalize($low, $unit, $test['units']) : null,
            'ref_high_normalized' => $high !== null ? LabRules::normalize($high, $unit, $test['units']) : null,
            'out' => LabRules::isOutOfRange((string) $row['comparator'], $value, $low, $high),
            'date' => $local['date'],
            'time' => $local['time'],
        ];
    }

    /**
     * "Tahlil ekle" (F14, F15): a session with one or more results and an optional document.
     *
     * @param array<string, mixed> $user
     * @param array{date: string, time: string, laboratory: string, note: string} $session
     * @param list<array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string}> $rows
     * @param array{tmp: string, name: string, error: int, uploaded: bool}|null $file
     * @return array{error: string|null, session_id: int|null}
     */
    public function createSession(array $user, array $session, array $rows, ?array $file): array
    {
        $uid = (int) $user['id'];
        $meta = $this->sessionMeta($user, $session);
        if (is_string($meta)) {
            return ['error' => $meta, 'session_id' => null];
        }
        $results = $this->validateRows($user, $rows);
        if (is_string($results)) {
            return ['error' => $results, 'session_id' => null];
        }
        if ($results === [] && $file === null) {
            return ['error' => 'lab.error.empty', 'session_id' => null];
        }
        $stored = null;
        if ($file !== null) {
            $res = $this->store->store($file['tmp'], $file['name'], $file['error'], $file['uploaded']);
            if ($res['error'] !== null) {
                return ['error' => $res['error'], 'session_id' => null];
            }
            $stored = $res['file'];
        }
        $sessionId = $this->labs->createSession($uid, $meta['utc'], $meta['date'], $meta['laboratory'], $meta['note']);
        $this->saveResults($uid, $sessionId, $results);
        if ($stored !== null) {
            $this->attachments->add($uid, $sessionId, $stored);
        }

        return ['error' => null, 'session_id' => $sessionId];
    }

    /**
     * Adds results to an existing session.
     *
     * @param array<string, mixed> $user
     * @param list<array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string}> $rows
     */
    public function addResults(array $user, int $sessionId, array $rows): ?string
    {
        $uid = (int) $user['id'];
        if ($this->labs->findSession($uid, $sessionId) === null) {
            return 'lab.error.not_found';
        }
        $results = $this->validateRows($user, $rows);
        if (is_string($results)) {
            return $results;
        }
        if ($results === []) {
            return 'lab.error.value';
        }
        $this->saveResults($uid, $sessionId, $results);

        return null;
    }

    /**
     * @param array<string, mixed> $user
     * @param array{date: string, time: string, laboratory: string, note: string} $session
     */
    public function updateSession(array $user, int $sessionId, array $session): ?string
    {
        $uid = (int) $user['id'];
        if ($this->labs->findSession($uid, $sessionId) === null) {
            return 'lab.error.not_found';
        }
        $meta = $this->sessionMeta($user, $session);
        if (is_string($meta)) {
            return $meta;
        }
        $this->labs->updateSession($uid, $sessionId, $meta['utc'], $meta['date'], $meta['laboratory'], $meta['note']);

        return null;
    }

    /** @param array<string, mixed> $user */
    public function deleteSession(array $user, int $sessionId): bool
    {
        $uid = (int) $user['id'];
        $files = $this->attachments->forSession($uid, $sessionId);
        if (!$this->labs->deleteSession($uid, $sessionId)) {
            return false;
        }
        foreach ($files as $f) {
            $this->store->delete((string) $f['stored_name']);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $user
     * @return int|null the result's session id when deleted
     */
    public function deleteResult(array $user, int $resultId): ?int
    {
        $uid = (int) $user['id'];
        $row = $this->labs->findResult($uid, $resultId);

        return $row !== null && $this->labs->deleteResult($uid, $resultId) ? (int) $row['session_id'] : null;
    }

    /**
     * @param array<string, mixed> $user
     * @param array{tmp: string, name: string, error: int, uploaded: bool} $file
     */
    public function addAttachment(array $user, int $sessionId, array $file): ?string
    {
        $uid = (int) $user['id'];
        if ($this->labs->findSession($uid, $sessionId) === null) {
            return 'lab.error.not_found';
        }
        $res = $this->store->store($file['tmp'], $file['name'], $file['error'], $file['uploaded']);
        if ($res['error'] !== null) {
            return $res['error'];
        }
        $this->attachments->add($uid, $sessionId, $res['file']);

        return null;
    }

    /**
     * @param array<string, mixed> $user
     * @return int|null the session id when deleted
     */
    public function deleteAttachment(array $user, int $id): ?int
    {
        $uid = (int) $user['id'];
        $row = $this->attachments->find($uid, $id);
        if ($row === null || !$this->attachments->delete($uid, $id)) {
            return null;
        }
        $this->store->delete((string) $row['stored_name']);

        return (int) $row['session_id'];
    }

    /**
     * A stored document of the user, for download.
     *
     * @param array<string, mixed> $user
     * @return array{path: string, row: array<string, mixed>}|null
     */
    public function attachmentFile(array $user, int $id): ?array
    {
        $row = $this->attachments->find((int) $user['id'], $id);
        $path = $row !== null ? $this->store->path((string) $row['stored_name']) : null;

        return $path === null ? null : ['path' => $path, 'row' => $row];
    }

    /**
     * Session detail: meta, results, documents.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null
     */
    public function session(array $user, int $sessionId): ?array
    {
        $uid = (int) $user['id'];
        $session = $this->labs->findSession($uid, $sessionId);
        if ($session === null) {
            return null;
        }
        $tests = $this->tests($user);
        $results = [];
        foreach ($this->labs->resultsForSession($uid, $sessionId) as $row) {
            $test = $tests[(int) $row['test_id']] ?? null;
            if ($test !== null) {
                $results[] = $this->present($user, $row + ['taken_at' => $session['taken_at']], $test);
            }
        }

        return [
            'session' => $session + ['local' => $this->local($user, (string) $session['taken_at'])],
            'results' => $results,
            'attachments' => $this->attachments->forSession($uid, $sessionId),
            'tests' => $tests,
        ];
    }

    /** @param array<string, mixed> $user */
    public function addCustomTest(array $user, string $name, string $unit, string $low, string $high): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $unit = trim($unit);
        if ($name === '' || mb_strlen($name) > 80) {
            return 'lab.error.test_name';
        }
        if ($unit === '' || mb_strlen($unit) > 20) {
            return 'lab.error.unit';
        }
        $range = self::range($low, $high);
        if (is_string($range)) {
            return $range;
        }
        $this->tests->addCustom((int) $user['id'], $name, $unit, $range[0], $range[1]);

        return null;
    }

    /** @param array<string, mixed> $user */
    public function toggleTest(array $user, int $testId): bool
    {
        $uid = (int) $user['id'];
        $row = $this->tests->find($uid, $testId);
        if ($row === null) {
            return false;
        }
        $this->tests->setVisible($uid, $testId, (int) $row['visible'] !== 1);

        return true;
    }

    /** @param array<string, mixed> $user */
    public function addWeight(array $user, string $date, string $time, string $kg, string $note): ?string
    {
        $utc = $this->pastUtc($user, $date, $time);
        if ($utc === null) {
            return 'lab.error.date';
        }
        $value = LabRules::parseNumber($kg);
        if ($value === null || $value < 20 || $value > 400) {
            return 'weight.error.kg';
        }
        $note = trim($note);
        if (mb_strlen($note) > 255) {
            return 'lab.error.text';
        }
        $this->weights->add((int) $user['id'], $utc, $date, round($value, 1), $note === '' ? null : $note);

        return null;
    }

    /** @param array<string, mixed> $user */
    public function deleteWeight(array $user, int $id): bool
    {
        return $this->weights->delete((int) $user['id'], $id);
    }

    /**
     * @param array<string, mixed> $user
     * @param array{date: string, time: string, laboratory: string, note: string} $in
     * @return array{utc: string, date: string, laboratory: string|null, note: string|null}|string
     */
    private function sessionMeta(array $user, array $in): array|string
    {
        $utc = $this->pastUtc($user, $in['date'], $in['time']);
        if ($utc === null) {
            return 'lab.error.date';
        }
        $lab = trim(preg_replace('/\s+/u', ' ', $in['laboratory']) ?? '');
        $note = trim($in['note']);
        if (mb_strlen($lab) > 120 || mb_strlen($note) > 255) {
            return 'lab.error.text';
        }

        return ['utc' => $utc, 'date' => $in['date'], 'laboratory' => $lab === '' ? null : $lab, 'note' => $note === '' ? null : $note];
    }

    /**
     * Validates result rows; rows without a value are skipped.
     *
     * @param array<string, mixed> $user
     * @param list<array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string}> $rows
     * @return list<array<string, mixed>>|string
     */
    private function validateRows(array $user, array $rows): array|string
    {
        $tests = $this->tests($user);
        $out = [];
        foreach (array_slice($rows, 0, self::MAX_ROWS) as $row) {
            if (trim($row['value']) === '') {
                continue;
            }
            $test = $tests[(int) $row['test_id']] ?? null;
            if ($test === null) {
                return 'lab.error.test';
            }
            $parsed = LabRules::parseValue($row['value']);
            if ($parsed === null) {
                return 'lab.error.value';
            }
            $unit = $row['unit'] === '' ? $test['unit'] : $row['unit'];
            if (!isset($test['units'][$unit])) {
                return 'lab.error.unit';
            }
            $range = self::range($row['ref_low'], $row['ref_high']);
            if (is_string($range)) {
                return $range;
            }
            $out[] = [
                'test' => $test,
                'comparator' => $parsed[0],
                'value' => $parsed[1],
                'unit' => $unit,
                'normalized' => LabRules::normalize($parsed[1], $unit, $test['units']),
                'low' => $range[0],
                'high' => $range[1],
            ];
        }

        return $out;
    }

    /** @param list<array<string, mixed>> $results */
    private function saveResults(int $uid, int $sessionId, array $results): void
    {
        foreach ($results as $r) {
            $this->labs->addResult($uid, $sessionId, $r['test']['id'], $r['comparator'], $r['value'], $r['unit'], $r['normalized'], $r['low'], $r['high']);
            if ($r['low'] !== null || $r['high'] !== null) {
                // Next time the same laboratory range is suggested (in the preferred unit).
                $this->tests->rememberRange(
                    $uid, $r['test']['id'],
                    $r['low'] !== null ? LabRules::normalize($r['low'], $r['unit'], $r['test']['units']) : null,
                    $r['high'] !== null ? LabRules::normalize($r['high'], $r['unit'], $r['test']['units']) : null,
                );
            }
        }
    }

    /** @return array{0: float|null, 1: float|null}|string */
    private static function range(string $low, string $high): array|string
    {
        $l = trim($low) === '' ? null : LabRules::parseNumber($low);
        $h = trim($high) === '' ? null : LabRules::parseNumber($high);
        if ((trim($low) !== '' && $l === null) || (trim($high) !== '' && $h === null) || ($l !== null && $h !== null && $l > $h)) {
            return 'lab.error.range';
        }

        return [$l, $h];
    }

    /** @param array<string, mixed> $user */
    private function pastUtc(array $user, string $date, string $time): ?string
    {
        if (!LocalTime::isDate($date) || $date < '1990-01-01') {
            return null;
        }
        $utc = LocalTime::localToUtc($date, $time, (string) $user['timezone']);

        return $utc !== null && $utc <= $this->nowUtc() ? $utc : null;
    }

    /**
     * @param array<string, mixed> $user
     * @return array{date: string, time: string}
     */
    public function local(array $user, string $utc): array
    {
        $d = LocalTime::fromUtc($utc, (string) $user['timezone']);

        return ['date' => $d->format('Y-m-d'), 'time' => $d->format('H:i')];
    }

    /** @param array<string, mixed> $user */
    public function now(array $user): array
    {
        return $this->local($user, $this->nowUtc());
    }

    private function nowUtc(): string
    {
        return $this->utcNow ?? Database::now();
    }
}
