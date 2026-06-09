<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * A patient record persisted in the demo SQLite database. The sql:queryRewriting
 * obligation narrows reads to the rows whose tenant matches the subject, so two
 * subjects see disjoint row sets from the same query.
 */
#[Entity]
#[Table(name: 'patient_record')]
class PatientRecord
{
    public function __construct(
        #[Id]
        #[Column(type: 'string')]
        public string $id,
        #[Column(name: 'tenant_id', type: 'integer')]
        public int $tenantId,
        #[Column(type: 'string')]
        public string $name,
        #[Column(type: 'string')]
        public string $diagnosis,
    ) {
    }
}
