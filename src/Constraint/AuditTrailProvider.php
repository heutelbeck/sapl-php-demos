<?php

declare(strict_types=1);

namespace App\Constraint;

use App\Service\AuditLog;
use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Consumer;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;

/**
 * Handles `auditTrail` obligations: an output consumer that records each response
 * into the audit log without altering it.
 */
final class AuditTrailProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'auditTrail';
    private const int PRIORITY = 25;

    public function __construct(
        private readonly AuditLog $auditLog,
    ) {
    }

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }
        $action = ConstraintGuards::stringField($constraint, 'action') ?? 'unknown';

        return [
            new ScopedHandler(
                new Consumer(function (mixed $value) use ($action): void {
                    $this->auditLog->record([
                        'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
                        'action' => $action,
                        'value' => $value,
                    ]);
                }),
                SignalKind::OUTPUT,
                self::PRIORITY,
            ),
        ];
    }
}
