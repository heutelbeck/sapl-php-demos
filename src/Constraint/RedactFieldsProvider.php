<?php

declare(strict_types=1);

namespace App\Constraint;

use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Mapper;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;

/**
 * Handles `redactFields` obligations: an output mapper that replaces the named
 * fields of a result object with "[REDACTED]".
 */
final class RedactFieldsProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'redactFields';
    private const string REDACTED = '[REDACTED]';
    private const int PRIORITY = 5;

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }
        $fields = ConstraintGuards::listField($constraint, 'fields') ?? [];
        $names = array_values(array_filter($fields, is_string(...)));

        return [
            new ScopedHandler(
                new Mapper(static function (mixed $value) use ($names): mixed {
                    if (!is_array($value)) {
                        return $value;
                    }
                    foreach ($names as $field) {
                        if (array_key_exists($field, $value)) {
                            $value[$field] = self::REDACTED;
                        }
                    }

                    return $value;
                }),
                SignalKind::OUTPUT,
                self::PRIORITY,
            ),
        ];
    }
}
