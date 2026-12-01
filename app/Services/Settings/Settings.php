<?php

declare(strict_types=1);

namespace App\Services\Settings;

use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Configurable settings (definitions: app/config/settings.php, values: `settings` table).
 *
 *   Settings::int('security.admin_login_max_attempts')
 *   Settings::get('evaluation.starters')
 *
 * Reads are cached for the request. A missing table, a missing row or an
 * invalid stored value all fall back to the definition's default, so a
 * settings problem never blocks sign-in or evaluation.
 */
final class Settings
{
    private static ?array $definitions = null;
    private static ?array $stored = null;
    private static ?PDO $pdo = null;

    /** Use this connection instead of the global $pdo (tests, CLI). */
    public static function usePdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
        self::$stored = null;
    }

    /** @return array<string, array> key => definition, optionally for one section */
    public static function definitions(?string $section = null): array
    {
        self::$definitions ??= require dirname(__DIR__, 2) . '/config/settings.php';

        return $section === null
            ? self::$definitions
            : array_filter(self::$definitions, static fn (array $d): bool => $d['section'] === $section);
    }

    public static function get(string $key): mixed
    {
        $definition = self::definitions()[$key] ?? throw new InvalidArgumentException("Unknown setting: {$key}");

        $stored = self::stored();

        if (array_key_exists($key, $stored)) {
            try {
                return self::clean($definition, json_decode($stored[$key], true, 16, JSON_THROW_ON_ERROR));
            } catch (Throwable) {
                // Invalid stored value: use the default below.
            }
        }

        return $definition['default'];
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /** @return array<string, mixed> key => current value for every setting in the section */
    public static function values(string $section): array
    {
        $values = [];
        foreach (array_keys(self::definitions($section)) as $key) {
            $values[$key] = self::get($key);
        }
        return $values;
    }

    /** When each setting in the section was last changed, and by whom (admin id). */
    public static function lastChange(string $section): ?array
    {
        $pdo = self::connection();
        $keys = array_keys(self::definitions($section));
        if (!$pdo || !$keys) {
            return null;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT s.updated_at, a.full_name, a.username FROM settings s
                 LEFT JOIN admins a ON a.admin_id = s.updated_by
                 WHERE s.setting_key IN (' . implode(',', array_fill(0, count($keys), '?')) . ')
                 ORDER BY s.updated_at DESC LIMIT 1'
            );
            $stmt->execute($keys);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return null;
        }

        return $row ? ['at' => $row['updated_at'], 'by' => ($row['full_name'] ?: $row['username']) ?: null] : null;
    }

    /**
     * Validates every setting of a section and stores the ones that changed.
     *
     * @param array<string, mixed> $input key => submitted value
     * @return list<string> keys that changed
     * @throws SettingsValidationException field errors keyed by setting key
     */
    public static function save(string $section, array $input, int $adminId): array
    {
        $definitions = self::definitions($section);
        if ($definitions === []) {
            throw new InvalidArgumentException('Unknown settings section.');
        }

        $clean = [];
        $errors = [];
        foreach ($definitions as $key => $definition) {
            if (!array_key_exists($key, $input)) {
                $errors[$key] = 'This value is required.';
                continue;
            }
            try {
                $clean[$key] = self::clean($definition, $input[$key]);
            } catch (InvalidArgumentException $e) {
                $errors[$key] = $e->getMessage();
            }
        }

        if (
            isset($clean['evaluation.comment_min'], $clean['evaluation.comment_max'])
            && $clean['evaluation.comment_min'] >= $clean['evaluation.comment_max']
        ) {
            $errors['evaluation.comment_max'] = 'Must be greater than the minimum comment length.';
        }

        if ($errors) {
            throw new SettingsValidationException($errors);
        }

        $changed = array_keys(array_filter(
            $clean,
            static fn ($value, $key): bool => $value !== self::get($key),
            ARRAY_FILTER_USE_BOTH
        ));

        if ($changed === []) {
            return [];
        }

        $pdo = self::connection() ?? throw new \RuntimeException('Settings are unavailable right now.');
        $stmt = $pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
        );

        $pdo->beginTransaction();
        try {
            foreach ($changed as $key) {
                $stmt->execute([$key, json_encode($clean[$key], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $adminId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        self::$stored = null;

        return $changed;
    }

    /**
     * Returns the value in its stored form or throws InvalidArgumentException
     * with a message for the form.
     */
    private static function clean(array $definition, mixed $value): mixed
    {
        switch ($definition['type']) {
            case 'int':
                if (is_string($value) && preg_match('/^\s*\d+\s*$/', $value)) {
                    $value = (int) $value;
                }
                if (!is_int($value) || $value < $definition['min'] || $value > $definition['max']) {
                    throw new InvalidArgumentException("Enter a whole number from {$definition['min']} to {$definition['max']}.");
                }
                return $value;

            case 'labels':
                if (!is_array($value) || count($value) !== $definition['count']) {
                    throw new InvalidArgumentException("Enter all {$definition['count']} labels.");
                }
                $labels = [];
                foreach (array_values($value) as $i => $label) {
                    $label = is_string($label) ? trim(preg_replace('/\s+/u', ' ', $label) ?? '') : '';
                    if ($label === '' || mb_strlen($label) > $definition['max_length']) {
                        throw new InvalidArgumentException('Label ' . ($i + 1) . " must be 1–{$definition['max_length']} characters.");
                    }
                    $labels[] = $label;
                }
                return $labels;

            case 'starters':
                if (!is_array($value) || count($value) > $definition['max_items']) {
                    throw new InvalidArgumentException("Add up to {$definition['max_items']} quick starters.");
                }
                $starters = [];
                $seen = [];
                foreach (array_values($value) as $i => $item) {
                    $n = $i + 1;
                    $label = is_array($item) && is_string($item['label'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $item['label']) ?? '') : '';
                    $text = is_array($item) && is_string($item['text'] ?? null) ? trim($item['text']) : '';
                    if ($label === '' || mb_strlen($label) > $definition['label_length']) {
                        throw new InvalidArgumentException("Starter {$n}: the chip label must be 1–{$definition['label_length']} characters.");
                    }
                    if ($text === '' || mb_strlen($text) > $definition['text_length']) {
                        throw new InvalidArgumentException("Starter {$n}: the comment text must be 1–{$definition['text_length']} characters.");
                    }
                    if (isset($seen[mb_strtolower($label)])) {
                        throw new InvalidArgumentException("Starter {$n}: the label \"{$label}\" is used twice.");
                    }
                    $seen[mb_strtolower($label)] = true;
                    $starters[] = ['label' => $label, 'text' => $text];
                }
                return $starters;
        }

        throw new InvalidArgumentException('Unsupported setting.');
    }

    /** @return array<string, string> key => JSON value */
    private static function stored(): array
    {
        if (self::$stored !== null) {
            return self::$stored;
        }

        $pdo = self::connection();
        if (!$pdo) {
            return [];
        }

        try {
            $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            // Table not created yet (migration not run): defaults everywhere.
            error_log('[Settings] ' . $e->getMessage());
            $rows = [];
        }

        return self::$stored = $rows;
    }

    private static function connection(): ?PDO
    {
        return self::$pdo ?? (($GLOBALS['pdo'] ?? null) instanceof PDO ? $GLOBALS['pdo'] : null);
    }
}
