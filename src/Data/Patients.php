<?php

declare(strict_types=1);

namespace App\Data;

/**
 * In-memory patient records shared by the controller-layer and service-layer
 * endpoints. The same data the other demos use, so the shared policies and their
 * content-filter obligations produce identical results across PEPs.
 */
final class Patients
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
            [
                'id' => 'P-001',
                'name' => 'Jane Doe',
                'ssn' => '123-45-6789',
                'diagnosis' => 'healthy',
                'classification' => 'INTERNAL',
                'email' => 'jane.doe@example.com',
                'internal_notes' => 'Follow-up scheduled for next week',
            ],
            [
                'id' => 'P-002',
                'name' => 'John Smith',
                'ssn' => '987-65-4321',
                'diagnosis' => 'checkup',
                'classification' => 'CONFIDENTIAL',
                'email' => 'john.smith@example.com',
                'internal_notes' => '',
            ],
            [
                'id' => 'P-003',
                'name' => 'Alice Johnson',
                'ssn' => '555-12-3456',
                'diagnosis' => 'healthy',
                'classification' => 'PUBLIC',
                'email' => 'alice.j@example.com',
                'internal_notes' => '',
            ],
        ];
    }

    /**
     * @return array<string, string>|null
     */
    public static function byId(string $id): ?array
    {
        foreach (self::all() as $patient) {
            if ($patient['id'] === $id) {
                return $patient;
            }
        }

        return null;
    }
}
