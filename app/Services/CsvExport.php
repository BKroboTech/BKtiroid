<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\LocalTime;
use ZipArchive;

/**
 * Spreadsheet export (F33): doses, labs, weight and supplies as separate CSV files
 * in one ZIP. UTF-8 with BOM, delimiter / date / decimal format from the language.
 */
final class CsvExport
{
    public function __construct(private Database $db)
    {
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, string> file name => CSV contents
     */
    public function files(array $user): array
    {
        $uid = (int) $user['id'];
        $tz = (string) $user['timezone'];
        $date = static fn (string $ymd): string => self::date($ymd);
        $local = static function (string $utc) use ($tz): array {
            $d = LocalTime::fromUtc($utc, $tz);

            return [self::date($d->format('Y-m-d')), $d->format('H:i')];
        };

        $doses = [[t('csv.date'), t('csv.time'), t('csv.medication'), t('csv.strength_ug'), t('csv.quantity'), t('csv.total_ug'), t('csv.source'), t('csv.note')]];
        foreach ($this->db->all(
            'SELECT l.*, m.name AS medication FROM dose_logs l LEFT JOIN medications m ON m.id = l.medication_id WHERE l.user_id = ? ORDER BY l.taken_at, l.id',
            [$uid]
        ) as $r) {
            [, $time] = $local((string) $r['taken_at']);
            $doses[] = [$date((string) $r['local_date']), $time, (string) ($r['medication'] ?? ''), (int) $r['dose_ug'], (int) $r['quantity'],
                (int) $r['dose_ug'] * (int) $r['quantity'], in_array($r['source'], ['tap', 'backfill', 'edit'], true) ? t('csv.source.' . $r['source']) : (string) $r['source'], (string) ($r['note'] ?? '')];
        }

        $labs = [[t('csv.date'), t('csv.time'), t('csv.laboratory'), t('csv.test'), t('csv.value'), t('csv.unit'), t('csv.ref_low'), t('csv.ref_high'), t('csv.note')]];
        foreach ($this->db->all(
            'SELECT r.*, s.taken_at, s.laboratory, s.note AS session_note, t.code, t.name
             FROM lab_results r JOIN lab_sessions s ON s.id = r.session_id JOIN lab_tests t ON t.id = r.test_id
             WHERE r.user_id = ? ORDER BY s.taken_at, r.id',
            [$uid]
        ) as $r) {
            [$d, $time] = $local((string) $r['taken_at']);
            $labs[] = [$d, $time, (string) ($r['laboratory'] ?? ''), lab_name($r),
                ($r['comparator'] !== '=' ? $r['comparator'] : '') . self::number((string) $r['value']), (string) $r['unit'],
                $r['ref_low'] === null ? '' : self::number((string) $r['ref_low']), $r['ref_high'] === null ? '' : self::number((string) $r['ref_high']),
                (string) ($r['session_note'] ?? '')];
        }

        $weights = [[t('csv.date'), t('csv.time'), t('csv.kg'), t('csv.note')]];
        foreach ($this->db->all('SELECT * FROM weights WHERE user_id = ? ORDER BY measured_at, id', [$uid]) as $r) {
            [$d, $time] = $local((string) $r['measured_at']);
            $weights[] = [$d, $time, self::number((string) $r['kg']), (string) ($r['note'] ?? '')];
        }

        $supplies = [[t('csv.date'), t('csv.medication'), t('csv.strength_ug'), t('csv.quantity'), t('csv.pharmacy'), t('csv.price'), t('csv.currency'), t('csv.note')]];
        foreach ($this->db->all('SELECT * FROM supplies WHERE user_id = ? ORDER BY supplied_at, id', [$uid]) as $r) {
            [$d] = $local((string) $r['supplied_at']);
            $supplies[] = [$d, (string) $r['medication_name'], (int) $r['dose_ug'], (int) $r['quantity'], (string) ($r['pharmacy'] ?? ''),
                $r['price'] === null ? '' : self::number((string) $r['price']), (string) $r['currency'], (string) ($r['note'] ?? '')];
        }

        return [
            t('csv.file.doses') . '.csv' => self::csv($doses),
            t('csv.file.labs') . '.csv' => self::csv($labs),
            t('csv.file.weights') . '.csv' => self::csv($weights),
            t('csv.file.supplies') . '.csv' => self::csv($supplies),
        ];
    }

    /** @param array<string, mixed> $user */
    public function zip(array $user, string $target): int
    {
        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Cannot create CSV archive');
        }
        foreach ($this->files($user) as $name => $csv) {
            $zip->addFromString($name, $csv);
        }
        $zip->close();

        return (int) filesize($target);
    }

    /**
     * CSV text with BOM, the language's delimiter and CRLF line ends.
     *
     * @param list<list<string|int>> $rows
     */
    public static function csv(array $rows, ?string $delimiter = null): string
    {
        $delimiter ??= t('csv.delimiter');
        $out = "\xEF\xBB\xBF";
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $cell) {
                $cells[] = self::cell($cell, $delimiter);
            }
            $out .= implode($delimiter, $cells) . "\r\n";
        }

        return $out;
    }

    /** One quoted cell; text that a spreadsheet would treat as a formula gets a leading apostrophe. */
    public static function cell(string|int $value, string $delimiter): string
    {
        if (is_int($value)) {
            return (string) $value;
        }
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) && !preg_match('/^[<>]?-?\d+([.,]\d+)?$/', $value)) {
            $value = "'" . $value;
        }
        if ($value === '' || strpbrk($value, $delimiter . "\"\r\n'") !== false || $value !== trim($value)) {
            return '"' . str_replace('"', '""', $value) . '"';
        }

        return $value;
    }

    private static function date(string $ymd): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);

        return $d === false ? $ymd : $d->format(t('csv.date_format'));
    }

    /** DECIMAL string → language format with trailing zeros removed. */
    private static function number(string $value): string
    {
        $v = rtrim(rtrim($value, '0'), '.');

        return str_replace('.', t('number.decimal'), $v === '' || $v === '-' ? '0' : $v);
    }
}
