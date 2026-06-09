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
 * Handles `injectTimestamp` obligations: an input mapper that sets the protected
 * method's first argument to a policy-generated timestamp before it runs. PHP
 * arguments are positional, so the demo endpoint declares the timestamp as its
 * first parameter (the reference demos inject a named keyword argument).
 */
final class InjectTimestampProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'injectTimestamp';
    private const int PRIORITY = 0;

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }

        return [
            new ScopedHandler(
                new Mapper(static function (mixed $value): mixed {
                    if ($value instanceof MethodInvocation) {
                        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
                        if ([] === $value->arguments) {
                            $value->arguments[] = $timestamp;
                        } else {
                            $value->arguments[0] = $timestamp;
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
