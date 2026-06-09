<?php

declare(strict_types=1);

namespace App\Data;

/**
 * In-memory documents at the four classification levels, used by the
 * classification-filter obligation demo.
 */
final class Documents
{
    private function __construct()
    {
    }

    /**
     * @return list<array<string, string>>
     */
    public static function all(): array
    {
        return [
            ['id' => 'D-1', 'title' => 'Public Brochure', 'classification' => 'PUBLIC'],
            ['id' => 'D-2', 'title' => 'Internal Memo', 'classification' => 'INTERNAL'],
            ['id' => 'D-3', 'title' => 'Confidential Report', 'classification' => 'CONFIDENTIAL'],
            ['id' => 'D-4', 'title' => 'Secret Dossier', 'classification' => 'SECRET'],
        ];
    }
}
