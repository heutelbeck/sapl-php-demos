<?php

declare(strict_types=1);

namespace App\Constraint;

use RuntimeException;
use Sapl\Pep\Constraints\ConstraintGuards;
use Sapl\Pep\Constraints\ConstraintHandlerProvider;
use Sapl\Pep\Constraints\Mapper;
use Sapl\Pep\Constraints\ScopedHandler;
use Sapl\Pep\Constraints\SignalKind;
use Throwable;

/**
 * Handles `enrichError` obligations: an error mapper that appends a support URL to
 * the message of an error raised by the protected method.
 */
final class EnrichErrorProvider implements ConstraintHandlerProvider
{
    private const string CONSTRAINT_TYPE = 'enrichError';
    private const string DEFAULT_SUPPORT_URL = 'https://support.example.com';
    private const int PRIORITY = 0;

    public function getConstraintHandlers(mixed $constraint, array $supportedSignals): array
    {
        if (!ConstraintGuards::isOfType($constraint, self::CONSTRAINT_TYPE)) {
            return [];
        }
        $supportUrl = ConstraintGuards::stringField($constraint, 'supportUrl') ?? self::DEFAULT_SUPPORT_URL;

        return [
            new ScopedHandler(
                new Mapper(static function (mixed $value) use ($supportUrl): mixed {
                    if ($value instanceof Throwable) {
                        return new RuntimeException($value->getMessage().' | Support: '.$supportUrl, 0, $value);
                    }

                    return $value;
                }),
                SignalKind::ERROR,
                self::PRIORITY,
            ),
        ];
    }
}
