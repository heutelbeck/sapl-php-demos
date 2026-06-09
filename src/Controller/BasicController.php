<?php

declare(strict_types=1);

namespace App\Controller;

use App\Data\Patients;
use App\Service\PatientService;
use Sapl\Symfony\PostEnforce;
use Sapl\Symfony\PreEnforce;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pre/Post enforcement at both layers, in one controller. The first three actions
 * carry the enforcement attribute themselves (controller-layer). The remaining
 * actions carry no attribute and delegate to {@see PatientService}, where the
 * enforcement attribute lives (service-layer). Either way the action returns a
 * plain array that is rendered to JSON after the output obligations have run.
 */
final class BasicController
{
    public function __construct(
        private readonly PatientService $patients,
    ) {
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/patient/{id}', methods: ['GET'])]
    #[PreEnforce(action: 'readPatient', resource: 'patient')]
    public function patient(string $id): array
    {
        $patient = Patients::byId($id);
        if (null === $patient) {
            throw new NotFoundHttpException('Patient not found');
        }

        return $patient;
    }

    /**
     * @return list<array<string, string>>
     */
    #[Route('/api/patients', methods: ['GET'])]
    #[PostEnforce(action: 'readPatients', resource: 'patients')]
    public function patients(): array
    {
        return Patients::all();
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/transfer', methods: ['POST'])]
    #[PreEnforce(action: 'transfer', resource: 'account')]
    public function transfer(#[MapQueryParameter] float $amount = 10000.0): array
    {
        return ['transferred' => $amount, 'recipient' => 'default-account', 'status' => 'completed'];
    }

    /**
     * @return list<array<string, string>>
     */
    #[Route('/api/services/patients', methods: ['GET'])]
    public function servicePatients(): array
    {
        return $this->patients->listPatients();
    }

    /**
     * @return list<array<string, string>>
     */
    #[Route('/api/services/patients/find', methods: ['GET'])]
    public function serviceFind(#[MapQueryParameter] string $name = ''): array
    {
        return $this->patients->findPatient($name);
    }

    /**
     * @return list<array<string, string>>
     */
    #[Route('/api/services/patients/search', methods: ['GET'])]
    public function serviceSearch(#[MapQueryParameter] string $q = ''): array
    {
        return $this->patients->searchPatients($q);
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/services/patients/{id}/summary', methods: ['GET'], requirements: ['id' => 'P-\\d+'])]
    public function serviceSummary(string $id): array
    {
        $summary = $this->patients->getPatientSummary($id);
        if (null === $summary) {
            throw new NotFoundHttpException('Patient not found');
        }

        return $summary;
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/services/patients/{id}', methods: ['GET'], requirements: ['id' => 'P-\\d+'])]
    public function serviceDetail(string $id): array
    {
        $patient = $this->patients->getPatientDetail($id);
        if (null === $patient) {
            throw new NotFoundHttpException('Patient not found');
        }

        return $patient;
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/services/transfer', methods: ['POST'])]
    public function serviceTransfer(#[MapQueryParameter] float $amount = 10000.0): array
    {
        return $this->patients->doTransfer($amount);
    }
}
