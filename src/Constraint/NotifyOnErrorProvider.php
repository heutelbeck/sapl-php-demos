<?php

declare(strict_types=1);

namespace App\Constraint;

use Psr\Log\LoggerInterface;
use Sapl\Pep\Constraints\Consumer;
use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;
use Throwable;

/**
 * Handles `notifyOnError` obligations: an error consumer that logs an error raised
 * by the protected method as a side effect, without altering it.
 */
final class NotifyOnErrorProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'notifyOnError';
    private const int PRIORITY = 0;

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }

        return [
            new ScopedHandler(
                new Consumer(function (mixed $value): void {
                    if ($value instanceof Throwable) {
                        $this->logger->warning('[ERROR-NOTIFY] {message}', ['message' => $value->getMessage()]);
                    }
                }),
                SignalKind::ERROR,
                self::PRIORITY,
            ),
        ];
    }
}
