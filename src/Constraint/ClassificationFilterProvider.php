<?php

declare(strict_types=1);

namespace App\Constraint;

use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Mapper;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;

/**
 * Handles `filterByClassification` obligations: an output mapper that drops list
 * elements whose classification exceeds the policy-defined maximum. Elements with
 * an unknown or missing classification are dropped (fail closed).
 */
final class ClassificationFilterProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'filterByClassification';
    private const int PRIORITY = 10;

    /** @var array<string, int> */
    private const array LEVELS = ['PUBLIC' => 0, 'INTERNAL' => 1, 'CONFIDENTIAL' => 2, 'SECRET' => 3];

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }
        $maxRank = self::LEVELS[ConstraintGuards::stringField($constraint, 'maxLevel') ?? 'PUBLIC'] ?? 0;

        return [
            new ScopedHandler(
                new Mapper(static function (mixed $value) use ($maxRank): mixed {
                    if (!is_array($value) || !array_is_list($value)) {
                        return $value;
                    }

                    return array_values(array_filter($value, static function (mixed $element) use ($maxRank): bool {
                        if (!is_array($element) || !isset($element['classification']) || !is_string($element['classification'])) {
                            return false;
                        }
                        $rank = self::LEVELS[$element['classification']] ?? null;

                        return null !== $rank && $rank <= $maxRank;
                    }));
                }),
                SignalKind::OUTPUT,
                self::PRIORITY,
            ),
        ];
    }
}
