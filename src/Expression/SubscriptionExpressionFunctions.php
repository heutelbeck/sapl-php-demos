<?php

declare(strict_types=1);

namespace App\Expression;

use Symfony\Component\ExpressionLanguage\ExpressionFunction;
use Symfony\Component\ExpressionLanguage\ExpressionFunctionProviderInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Adds a `bearerToken(request)` function to the expression language used by the
 * enforcement attributes, so a subscription's `secrets` can carry the raw JWT from
 * the Authorization header (the PDP's jwt attribute decodes and verifies it).
 */
final class SubscriptionExpressionFunctions implements ExpressionFunctionProviderInterface
{
    /**
     * @return list<ExpressionFunction>
     */
    public function getFunctions(): array
    {
        return [
            new ExpressionFunction(
                'bearerToken',
                static fn (string $request): string => sprintf('(%s)', $request),
                static function (array $context, mixed $request): ?string {
                    if (!$request instanceof Request) {
                        return null;
                    }
                    $header = $request->headers->get('Authorization');

                    return is_string($header) && str_starts_with($header, 'Bearer ')
                        ? substr($header, 7)
                        : null;
                },
            ),
        ];
    }
}
