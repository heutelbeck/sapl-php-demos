<?php

declare(strict_types=1);

namespace App\Controller;

use Sapl\Symfony\PreEnforce;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Routing\Attribute\Route;

/**
 * ABAC over JWT claims. The subscription carries the request path parameters as
 * the resource and the raw bearer token as a secret; the policy decodes the JWT on
 * the PDP and checks the clinician role plus a pilot-id match. clinician1
 * (pilotId 1) may export pilot 1 but not pilot 2.
 */
final class ExportController
{
    /**
     * @return array<string, string>
     */
    #[Route('/api/exportData/{pilotId}/{sequenceId}', methods: ['GET'])]
    #[PreEnforce(
        action: 'exportData',
        resource: new Expression("{'pilotId': args['pilotId'], 'sequenceId': args['sequenceId']}"),
        secrets: new Expression("{'jwt': bearerToken(request)}"),
    )]
    public function exportData(string $pilotId, string $sequenceId): array
    {
        return ['pilotId' => $pilotId, 'sequenceId' => $sequenceId, 'data' => 'export-payload'];
    }
}
