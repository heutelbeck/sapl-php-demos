<?php

declare(strict_types=1);

namespace App\Constraint;

use Psr\Log\LoggerInterface;
use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Runner;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;

/**
 * Handles `logAccess` obligations: logs the policy-defined message once per
 * decision. A decision-scoped runner, so the message is recorded whether the
 * call is blocking or streaming.
 */
final class LogAccessProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'logAccess';

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }
        $message = ConstraintGuards::stringField($constraint, 'message') ?? 'Access logged';

        return [
            new ScopedHandler(
                new Runner(fn () => $this->logger->info('[POLICY] {message}', ['message' => $message])),
                SignalKind::DECISION,
                0,
            ),
        ];
    }
}
