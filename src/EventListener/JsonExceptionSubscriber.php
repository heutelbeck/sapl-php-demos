<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Renders any uncaught exception as a JSON error response, so the API demo never
 * returns an HTML error page. Runs after the SAPL bundle's own access-denied
 * listener (priority 0) and yields to it when it has already produced a response,
 * so a policy denial stays a 403. An enriched error from the error-pipeline demo
 * surfaces its message (including the policy-added support URL) here.
 */
final class JsonExceptionSubscriber implements EventSubscriberInterface
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', -64]];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (null !== $event->getResponse()) {
            return;
        }
        $throwable = $event->getThrowable();
        $status = $throwable instanceof HttpExceptionInterface
            ? $throwable->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;
        $event->setResponse(new JsonResponse(['error' => $throwable->getMessage()], $status));
    }
}
