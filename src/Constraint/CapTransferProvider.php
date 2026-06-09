<?php

declare(strict_types=1);

namespace App\Constraint;

use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Mapper;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;
use Sapl\Pep\MethodInvocation;

/**
 * Handles `capTransferAmount` obligations: an input mapper that caps the first
 * numeric argument exceeding the policy-defined maximum before the protected
 * method runs, so the method never sees an amount above the cap.
 */
final class CapTransferProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'capTransferAmount';
    private const int PRIORITY = 10;

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE) || !is_array($constraint)) {
            return [];
        }
        $max = $constraint['maxAmount'] ?? 0;
        if (!is_int($max) && !is_float($max)) {
            return [];
        }

        return [
            new ScopedHandler(
                new Mapper(static function (mixed $value) use ($max): mixed {
                    if ($value instanceof MethodInvocation) {
                        foreach ($value->arguments as $index => $argument) {
                            if ((is_int($argument) || is_float($argument)) && $argument > $max) {
                                $value->arguments[$index] = $max;
                                break;
                            }
                        }
                    }

                    return $value;
                }),
                SignalKind::INPUT,
                self::PRIORITY,
            ),
        ];
    }
}
