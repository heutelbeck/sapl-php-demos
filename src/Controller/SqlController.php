<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\PatientRecord;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sapl\Symfony\PreEnforce;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Demonstrates the SQL query-rewriting shim. The #[PreEnforce] policy returns a
 * sql:queryRewriting obligation that narrows the patient rows to the subject's
 * tenant. The handler issues the same query for every subject; the obligation,
 * applied by the Doctrine SaplSqlFilter, narrows the rows transparently, so two
 * subjects see disjoint result sets. A malformed obligation fails closed with a
 * 403 at query time.
 */
final class SqlController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Route('/sql/patients', methods: ['GET'])]
    #[PreEnforce(subject: new Expression('subject["username"]'), action: 'readSqlPatients', resource: 'patients')]
    public function patients(): array
    {
        $this->seedIfEmpty();
        $records = $this->entityManager->getRepository(PatientRecord::class)->findBy([], ['id' => 'ASC']);

        return array_map(static fn (PatientRecord $record): array => [
            'id' => $record->id,
            'tenantId' => $record->tenantId,
            'name' => $record->name,
            'diagnosis' => $record->diagnosis,
        ], $records);
    }

    private function seedIfEmpty(): void
    {
        $metadata = $this->entityManager->getClassMetadata(PatientRecord::class);
        (new SchemaTool($this->entityManager))->updateSchema([$metadata]);
        $repository = $this->entityManager->getRepository(PatientRecord::class);
        if ([] !== $repository->findBy([], null, 1)) {
            return;
        }
        $this->entityManager->persist(new PatientRecord('P-001', 7, 'Jane Doe', 'healthy'));
        $this->entityManager->persist(new PatientRecord('P-002', 7, 'John Smith', 'checkup'));
        $this->entityManager->persist(new PatientRecord('P-003', 9, 'Carol Roe', 'referral'));
        $this->entityManager->persist(new PatientRecord('P-004', 9, 'Dan Poe', 'observation'));
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
