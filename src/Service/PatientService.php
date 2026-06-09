<?php

declare(strict_types=1);

namespace App\Service;

use App\Data\Patients;
use Sapl\Symfony\PostEnforce;
use Sapl\Symfony\PreEnforce;
use Symfony\Component\ExpressionLanguage\Expression;

/**
 * Service-layer PreEnforce / PostEnforce. The enforcement attributes sit on the
 * domain methods, not the HTTP handler, so a thin controller can call these and
 * the same policies apply. Not final, so the compiler-pass proxy can extend it.
 */
class PatientService
{
    /**
     * @return list<array<string, string>>
     */
    #[PreEnforce(action: 'listPatients', resource: 'patients')]
    public function listPatients(): array
    {
        return Patients::all();
    }

    /**
     * @return array<string, string>|null
     */
    #[PostEnforce(action: 'getPatientDetail', resource: new Expression("{'type': 'patientDetail', 'data': returnValue}"))]
    public function getPatientDetail(string $id): ?array
    {
        return Patients::byId($id);
    }

    /**
     * @return list<array<string, string>>
     */
    #[PreEnforce(action: 'findPatient', resource: 'patient')]
    public function findPatient(string $name): array
    {
        $needle = strtolower($name);

        return array_values(array_filter(
            Patients::all(),
            static fn (array $patient): bool => str_contains(strtolower($patient['name']), $needle),
        ));
    }

    /**
     * @return array<string, string>|null
     */
    #[PreEnforce(action: 'getPatientSummary', resource: 'patientSummary')]
    public function getPatientSummary(string $id): ?array
    {
        $patient = Patients::byId($id);
        if (null === $patient) {
            return null;
        }
        $patient['insurance'] = 'INS-9876-XYZ';

        return $patient;
    }

    /**
     * @return list<array<string, string>>
     */
    #[PreEnforce(action: 'searchPatients', resource: 'patientSearch')]
    public function searchPatients(string $query): array
    {
        $needle = strtolower($query);

        return array_values(array_filter(Patients::all(), static fn (array $patient): bool => str_contains(strtolower($patient['name']), $needle)
            || str_contains(strtolower($patient['diagnosis']), $needle)));
    }

    /**
     * @return array<string, mixed>
     */
    #[PreEnforce(action: 'transfer', resource: 'account')]
    public function doTransfer(float $amount = 10000.0): array
    {
        return ['transferred' => $amount, 'status' => 'completed'];
    }
}
