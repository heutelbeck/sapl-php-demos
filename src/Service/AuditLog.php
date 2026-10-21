<?php

declare(strict_types=1);

namespace App\Service;

use const PHP_EOL;

/**
 * A file-backed audit log. PHP serves each request in a fresh process, so an
 * in-memory log would not survive between the request that records an entry and a
 * later request that reads it. The reference demos keep this in memory because
 * their runtimes are long-lived; here a small JSON-lines file gives the same
 * cross-request behaviour.
 */
final class AuditLog
{
    private readonly string $file;

    public function __construct(string $cacheDir)
    {
        $this->file = $cacheDir.'/sapl-demo-audit.log';
    }

    /**
     * @param array<string, mixed> $entry
     */
    public function record(array $entry): void
    {
        file_put_contents($this->file, json_encode($entry, JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    public function all(): array
    {
        if (!is_file($this->file)) {
            return [];
        }
        $entries = [];
        foreach (file($this->file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }
}
