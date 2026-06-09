<?php

declare(strict_types=1);

namespace App\Controller;

use Sapl\Api\AuthorizationSubscription;
use Sapl\Api\Decision;
use Sapl\Pdp\PolicyDecisionPoint;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Manual PDP access: the controller asks the PDP for a one-shot decision itself,
 * rather than delegating to an enforcement attribute. Demonstrates the lowest-level
 * entry point before the attribute-driven matrix endpoints.
 */
final class HelloController extends AbstractController
{
    public function __construct(
        private readonly PolicyDecisionPoint $pdp,
    ) {
    }

    #[Route('/api/hello', methods: ['GET'])]
    public function hello(): Response
    {
        $decision = $this->pdp->decideOnce(
            new AuthorizationSubscription(subject: 'anonymous', action: 'read', resource: 'hello'),
        );
        if (Decision::PERMIT !== $decision->decision) {
            return new JsonResponse(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        return new JsonResponse(['message' => 'hello']);
    }
}
