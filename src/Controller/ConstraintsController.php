<?php

declare(strict_types=1);

namespace App\Controller;

use App\Data\Documents;
use App\Data\Patients;
use App\Service\AuditLog;
use RuntimeException;
use Sapl\Symfony\PostEnforce;
use Sapl\Symfony\PreEnforce;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller-layer showcase of the constraint-handling vocabulary: content
 * filtering, field redaction, classification filtering, input injection, audit
 * consumers, the error pipeline, resource replacement, best-effort advice, and an
 * unhandled obligation that fails closed. Each endpoint returns a plain array (or
 * throws); output obligations run before the result is rendered to JSON.
 */
final class ConstraintsController
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/constraints/patient', methods: ['GET'])]
    #[PreEnforce(action: 'readPatient', resource: 'patient')]
    public function patient(): array
    {
        return Patients::byId('P-001') ?? throw new NotFoundHttpException();
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/constraints/patient-full', methods: ['GET'])]
    #[PreEnforce(action: 'readPatientFull', resource: 'patientFull')]
    public function patientFull(): array
    {
        return Patients::byId('P-001') ?? throw new NotFoundHttpException();
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/constraints/logged', methods: ['GET'])]
    #[PreEnforce(action: 'readLogged', resource: 'logged')]
    public function logged(): array
    {
        return [
            'message' => 'This response was logged by a policy obligation',
            'data' => ['patientId' => 'P-001', 'status' => 'active'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/constraints/audited', methods: ['GET'])]
    #[PreEnforce(action: 'readAudited', resource: 'audited')]
    public function audited(): array
    {
        return [
            'message' => 'This response was recorded in the audit trail',
            'record' => ['id' => 'MR-42', 'type' => 'blood-work', 'result' => 'normal'],
        ];
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    #[Route('/api/constraints/audit-log', methods: ['GET'])]
    public function auditLog(): array
    {
        return $this->auditLog->all();
    }

    /**
     * @return array<string, string|int>
     */
    #[Route('/api/constraints/redacted', methods: ['GET'])]
    #[PreEnforce(action: 'readRedacted', resource: 'redacted')]
    public function redacted(): array
    {
        return [
            'id' => 'R-1',
            'name' => 'Jane Doe',
            'ssn' => '123-45-6789',
            'creditCard' => '4111-1111-1111-1111',
            'balance' => 2500,
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    #[Route('/api/constraints/documents', methods: ['GET'])]
    #[PreEnforce(action: 'readDocuments', resource: 'documents')]
    public function documents(): array
    {
        return Documents::all();
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/constraints/timestamped', methods: ['GET'])]
    #[PreEnforce(action: 'readTimestamped', resource: 'timestamped')]
    public function timestamped(string $policyTimestamp = 'not injected'): array
    {
        return [
            'message' => 'This response includes a policy-injected timestamp',
            'policyTimestamp' => $policyTimestamp,
            'data' => ['sensor' => 'temp-01', 'value' => 2.5],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/constraints/error-demo', methods: ['GET'])]
    #[PreEnforce(action: 'readErrorDemo', resource: 'errorDemo')]
    public function errorDemo(): array
    {
        throw new RuntimeException('Simulated backend failure');
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/constraints/resource-replaced', methods: ['GET'])]
    #[PreEnforce(action: 'readReplaced', resource: 'replaced')]
    public function resourceReplaced(): array
    {
        return ['message' => 'You should NOT see this -- the PDP replaces this resource', 'originalData' => true];
    }

    /**
     * @return array<string, mixed>
     */
    #[Route('/api/constraints/advised', methods: ['GET'])]
    #[PreEnforce(action: 'readAdvised', resource: 'advised')]
    public function advised(): array
    {
        return ['message' => 'Access granted despite unhandled advice', 'data' => ['category' => 'medical']];
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/constraints/record/{id}', methods: ['GET'])]
    #[PostEnforce(action: 'readRecord', resource: new Expression("{'type': 'record', 'data': returnValue}"))]
    public function record(string $id): array
    {
        return ['id' => $id, 'value' => 'sensitive-data', 'classification' => 'confidential'];
    }

    /**
     * @return array<string, string>
     */
    #[Route('/api/constraints/unhandled', methods: ['GET'])]
    #[PreEnforce(action: 'readSecret', resource: 'secret')]
    public function unhandled(): array
    {
        return ['data' => 'you should not see this'];
    }

    /**
     * @return array<string, list<array<string, string>>>
     */
    #[Route('/api/constraints/audit', methods: ['GET'])]
    #[PostEnforce(action: 'readAudit', resource: 'audit')]
    public function audit(): array
    {
        return ['entries' => [['action' => 'login', 'timestamp' => '2026-01-01T00:00:00Z']]];
    }
}
