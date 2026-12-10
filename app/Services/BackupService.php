<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BackupLogRepository;
use App\Support\Database;
use App\Support\I18n;
use App\Support\Logger;
use App\Support\Migrator;
use App\Support\Paths;
use App\Support\Version;
use ZipArchive;

/**
 * Full backup and restore (F32): manifest.json + data.json + attachments/ in one ZIP.
 * Login data, devices, push subscriptions, Shortcuts and share links are neither
 * exported nor touched by a restore. Rows keep their ids, so the plan JSON
 * (which refers to strength ids) stays valid.
 */
final class BackupService
{
    public const FORMAT = 1;
    public const MAX_FILES = 2000;
    public const MAX_BYTES = 500 * 1024 * 1024;
    public const KEEP_SAFETY = 5;

    /** Tables in insert order (parents first). Value: how rows belong to the user. */
    public const TABLES = [
        'settings' => 'user',
        'medications' => 'user',
        'medication_strengths' => 'medication',
        'dose_plans' => 'user',
        'dose_logs' => 'user',
        'change_events' => 'user',
        'inventory' => 'user',
        'supplies' => 'user',
        'pharmacies' => 'user',
        'prescriptions' => 'user',
        'lab_tests' => 'user',
        'lab_sessions' => 'user',
        'lab_results' => 'user',
        'attachments' => 'user',
        'weights' => 'user',
        'appointments' => 'user',
    ];

    /** Settings that belong to this installation only (encrypted with its APP_KEY). */
    public const PRIVATE_SETTINGS = ['backup_password_enc'];

    private const PROFILE = ['name', 'locale', 'theme', 'timezone'];
    private const ENTRY = '/^(manifest\.json|data\.json|report\.pdf|attachments\/[a-f0-9]{32}\.(pdf|jpg|png))$/';

    /** @var array<string, list<string>>|null */
    private ?array $columns = null;

    public function __construct(
        private Database $db,
        private AttachmentStore $files,
        private ?string $utcNow = null,
        private ?string $safetyDir = null,
    )
    {
    }

    /** True when this PHP can write AES-256 encrypted ZIP files. */
    public static function aesSupported(): bool
    {
        return class_exists(ZipArchive::class)
            && method_exists(ZipArchive::class, 'setEncryptionName')
            && defined('ZipArchive::EM_AES_256')
            && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true);
    }

    public static function zipAvailable(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * Writes a backup ZIP to $target.
     *
     * @param array<string, mixed> $user
     * @param array<string, string> $extra entry name => file contents (e.g. report.pdf)
     * @return array{size: int, attachments: bool}
     */
    public function write(array $user, string $target, ?string $password = null, array $extra = [], bool $withAttachments = true): array
    {
        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Cannot create backup file');
        }
        $data = $this->data($user);
        $entries = [
            'manifest.json' => json_encode($this->manifest(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'data.json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ] + $extra;
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
            $this->protect($zip, $name, $password);
        }
        if ($withAttachments) {
            foreach ($data['tables']['attachments'] ?? [] as $row) {
                $path = $this->files->path((string) $row['stored_name']);
                if ($path !== null) {
                    $name = 'attachments/' . $row['stored_name'];
                    $zip->addFile($path, $name);
                    $this->protect($zip, $name, $password);
                }
            }
        }
        if (!$zip->close()) {
            throw new \RuntimeException('Cannot write backup file');
        }

        return ['size' => (int) filesize($target), 'attachments' => $withAttachments];
    }

    /**
     * The user's data, table by table.
     *
     * @param array<string, mixed> $user
     * @return array{profile: array<string, mixed>, tables: array<string, list<array<string, mixed>>>}
     */
    public function data(array $user): array
    {
        $uid = (int) $user['id'];
        $tables = [];
        foreach (self::TABLES as $table => $scope) {
            if (!$this->hasTable($table)) {
                continue;
            }
            $rows = $scope === 'medication'
                ? $this->db->all("SELECT s.* FROM `$table` s JOIN medications m ON m.id = s.medication_id WHERE m.user_id = ? ORDER BY s.id", [$uid])
                : $this->db->all("SELECT * FROM `$table` WHERE user_id = ? ORDER BY id", [$uid]);
            if ($table === 'settings') {
                $rows = array_values(array_filter($rows, static fn (array $r): bool => !in_array($r['key'], self::PRIVATE_SETTINGS, true)));
            }
            $tables[$table] = array_map(static function (array $r): array {
                unset($r['user_id']);

                return $r;
            }, $rows);
        }

        return ['profile' => array_intersect_key($user, array_flip(self::PROFILE)), 'tables' => $tables];
    }

    /**
     * Restores a backup over the user's current data.
     *
     * @param array<string, mixed> $user
     * @return array{error: string|null, counts: array<string, int>, skipped: int}
     */
    public function restore(array $user, string $zipPath, ?string $password = null): array
    {
        $fail = static fn (string $key): array => ['error' => $key, 'counts' => [], 'skipped' => 0];
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            return $fail('backup.error.invalid');
        }
        try {
            $check = $this->checkEntries($zip);
            if ($check !== null) {
                return $fail($check);
            }
            if ($password !== null && $password !== '') {
                $zip->setPassword($password);
            }
            $manifestRaw = $zip->getFromName('manifest.json');
            $dataRaw = $zip->getFromName('data.json');
            if ($manifestRaw === false || $dataRaw === false) {
                return $fail($this->encrypted($zip) ? 'backup.error.password' : 'backup.error.invalid');
            }
            $manifest = json_decode($manifestRaw, true);
            $data = json_decode($dataRaw, true);
            if (!is_array($manifest) || !is_array($data) || ($manifest['app'] ?? '') !== 'BKtiroid'
                || (int) ($manifest['format'] ?? 0) !== self::FORMAT || !is_array($data['tables'] ?? null)
                || !preg_match('/^\d{4}_[a-z0-9_]+$/', (string) ($manifest['schema'] ?? ''))) {
                return $fail('backup.error.invalid');
            }
            if (strcmp((string) $manifest['schema'], $this->schema()) > 0) {
                return $fail('backup.error.newer');
            }

            // Safety copy of the current state first (SPEC F32).
            $this->safety($user, 'restore');

            // Documents: re-validated and stored under new names before touching the database.
            $newFiles = [];
            $skipped = 0;
            $attachments = [];
            foreach ((array) ($data['tables']['attachments'] ?? []) as $row) {
                $stored = is_array($row) ? $this->extractAttachment($zip, $row) : null;
                if ($stored === null) {
                    $skipped++;
                    continue;
                }
                $newFiles[] = $stored['stored_name'];
                $attachments[] = array_merge($row, $stored);
            }
            $data['tables']['attachments'] = $attachments;
        } finally {
            $zip->close();
        }

        $uid = (int) $user['id'];
        $oldFiles = $this->hasTable('attachments')
            ? array_map(static fn (array $r): string => (string) $r['stored_name'], $this->db->all('SELECT stored_name FROM attachments WHERE user_id = ?', [$uid]))
            : [];
        $pdo = $this->db->pdo();
        $counts = [];
        $pdo->beginTransaction();
        try {
            $this->wipe($uid);
            foreach (self::TABLES as $table => $scope) {
                if (!$this->hasTable($table)) {
                    continue;
                }
                $counts[$table] = $this->insertRows($table, $uid, (array) ($data['tables'][$table] ?? []));
            }
            $this->restoreProfile($uid, (array) ($data['profile'] ?? []));
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            foreach ($newFiles as $name) {
                $this->files->delete($name);
            }
            Logger::warning('Backup restore failed: ' . $e->getMessage());

            return $fail('backup.error.restore');
        }
        foreach ($oldFiles as $name) {
            $this->files->delete($name);
        }

        return ['error' => null, 'counts' => $counts, 'skipped' => $skipped];
    }

    /**
     * Safety backup in storage/backups; keeps the newest few per user.
     *
     * @param array<string, mixed> $user
     */
    public function safety(array $user, string $reason): ?string
    {
        $dir = $this->safetyDir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return null;
        }
        $uid = (int) $user['id'];
        $name = sprintf('safety-u%d-%s-%s-%s.zip', $uid, gmdate('Ymd-His', strtotime(($this->utcNow ?? gmdate('Y-m-d H:i:s')) . ' UTC')), preg_replace('/[^a-z]/', '', $reason), bin2hex(random_bytes(4)));
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        try {
            $res = $this->write($user, $path);
            $this->log($uid, 'safety', BackupLogRepository::OK, $reason, $res['size']);
        } catch (\Throwable $e) {
            @unlink($path);
            Logger::warning('Safety backup failed: ' . $e->getMessage());

            return null;
        }
        $files = $this->safetyFiles($uid);
        foreach (array_slice($files, self::KEEP_SAFETY) as $old) {
            @unlink($dir . DIRECTORY_SEPARATOR . $old['name']);
        }

        return $path;
    }

    /** @return list<array{name: string, size: int, time: int}> newest first */
    public function safetyFiles(int $userId): array
    {
        $out = [];
        foreach (glob($this->safetyDir() . '/safety-u' . $userId . '-*.zip') ?: [] as $file) {
            $out[] = ['name' => basename($file), 'size' => (int) filesize($file), 'time' => (int) filemtime($file)];
        }
        usort($out, static fn (array $a, array $b): int => strcmp($b['name'], $a['name']));

        return $out;
    }

    public function safetyPath(int $userId, string $name): ?string
    {
        if (!preg_match('/^safety-u' . $userId . '-\d{8}-\d{6}-[a-z]+-[a-f0-9]{8}\.zip$/', $name)) {
            return null;
        }
        $path = $this->safetyDir() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public function safetyDir(): string
    {
        return $this->safetyDir ?? Paths::storage('backups');
    }

    public static function tempDir(): string
    {
        $dir = Paths::storage('tmp');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        return $dir;
    }

    public function log(int $userId, string $kind, string $status, ?string $ref = null, ?int $size = null, ?string $detail = null): void
    {
        if ($this->hasTable('backup_log')) {
            (new BackupLogRepository($this->db))->add($userId, $kind, $status, $ref, $detail, $size, $this->utcNow);
        }
    }

    /** Newest migration name of this installation. */
    public function schema(): string
    {
        $names = (new Migrator($this->db, Paths::root('database/migrations')))->available();

        return (string) end($names);
    }

    // ---------- Internals ----------

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        return [
            'app' => 'BKtiroid',
            'format' => self::FORMAT,
            'version' => Version::current(),
            'schema' => $this->schema(),
            'created_at' => $this->utcNow ?? gmdate('Y-m-d H:i:s'),
        ];
    }

    private function protect(ZipArchive $zip, string $name, ?string $password): void
    {
        if ($password !== null && $password !== '' && !$zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
            throw new \RuntimeException('Cannot encrypt backup');
        }
    }

    private function checkEntries(ZipArchive $zip): ?string
    {
        if ($zip->numFiles < 2 || $zip->numFiles > self::MAX_FILES + 3) {
            return 'backup.error.invalid';
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false || !preg_match(self::ENTRY, (string) $stat['name'])) {
                return 'backup.error.invalid';
            }
            $total += (int) $stat['size'];
            if ($total > self::MAX_BYTES) {
                return 'backup.error.too_big';
            }
        }

        return null;
    }

    private function encrypted(ZipArchive $zip): bool
    {
        $stat = $zip->statName('manifest.json');

        return is_array($stat) && (int) ($stat['encryption_method'] ?? 0) !== 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{stored_name: string, original_name: string, mime: string, size: int, sha256: string}|null
     */
    private function extractAttachment(ZipArchive $zip, array $row): ?array
    {
        $name = (string) ($row['stored_name'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $name)) {
            return null;
        }
        $contents = $zip->getFromName('attachments/' . $name);
        if ($contents === false || strlen($contents) > AttachmentStore::MAX_BYTES) {
            return null;
        }
        $tmp = tempnam(self::tempDir(), 'att');
        if ($tmp === false) {
            return null;
        }
        try {
            file_put_contents($tmp, $contents);
            $res = $this->files->store($tmp, (string) ($row['original_name'] ?? $name), UPLOAD_ERR_OK, false);
        } finally {
            @unlink($tmp);
        }

        return $res['file'];
    }

    private function wipe(int $uid): void
    {
        foreach (array_reverse(self::TABLES, true) as $table => $scope) {
            if (!$this->hasTable($table)) {
                continue;
            }
            if ($scope === 'medication') {
                $this->db->execute("DELETE s FROM `$table` s JOIN medications m ON m.id = s.medication_id WHERE m.user_id = ?", [$uid]);
            } elseif ($table === 'settings') {
                $marks = implode(',', array_fill(0, count(self::PRIVATE_SETTINGS), '?'));
                $this->db->execute("DELETE FROM settings WHERE user_id = ? AND `key` NOT IN ($marks)", array_merge([$uid], self::PRIVATE_SETTINGS));
            } else {
                $this->db->execute("DELETE FROM `$table` WHERE user_id = ?", [$uid]);
            }
        }
    }

    /** @param list<mixed> $rows */
    private function insertRows(string $table, int $uid, array $rows): int
    {
        $columns = $this->columns()[$table];
        $count = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($table === 'settings' && in_array($row['key'] ?? '', self::PRIVATE_SETTINGS, true)) {
                continue;
            }
            $values = array_intersect_key($row, array_flip($columns));
            unset($values['user_id']);
            if (in_array('user_id', $columns, true)) {
                $values['user_id'] = $uid;
            }
            $values = array_map(static fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v, $values);
            $names = implode(', ', array_map(static fn (string $c): string => '`' . $c . '`', array_keys($values)));
            $marks = implode(', ', array_fill(0, count($values), '?'));
            $this->db->execute("INSERT INTO `$table` ($names) VALUES ($marks)", array_values($values));
            $count++;
        }

        return $count;
    }

    /** @param array<string, mixed> $profile */
    private function restoreProfile(int $uid, array $profile): void
    {
        $set = [];
        if (array_key_exists('name', $profile)) {
            $name = $profile['name'] === null ? null : mb_substr(trim((string) $profile['name']), 0, 120);
            $set['name'] = $name === '' ? null : $name;
        }
        if (I18n::isSupported((string) ($profile['locale'] ?? ''))) {
            $set['locale'] = (string) $profile['locale'];
        }
        if (in_array($profile['theme'] ?? '', ['auto', 'light', 'dark'], true)) {
            $set['theme'] = (string) $profile['theme'];
        }
        if (in_array($profile['timezone'] ?? '', \DateTimeZone::listIdentifiers(), true)) {
            $set['timezone'] = (string) $profile['timezone'];
        }
        if ($set === []) {
            return;
        }
        $sql = implode(', ', array_map(static fn (string $c): string => "`$c` = ?", array_keys($set)));
        $this->db->execute("UPDATE users SET $sql, updated_at = ? WHERE id = ?", array_merge(array_values($set), [Database::now(), $uid]));
    }

    private function hasTable(string $table): bool
    {
        return isset($this->columns()[$table]);
    }

    /** @return array<string, list<string>> */
    private function columns(): array
    {
        if ($this->columns === null) {
            $this->columns = [];
            $rows = $this->db->all('SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY ORDINAL_POSITION');
            foreach ($rows as $r) {
                $this->columns[(string) $r['t']][] = (string) $r['c'];
            }
        }

        return $this->columns;
    }
}
