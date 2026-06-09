<?php

declare(strict_types=1);

namespace App\EventListener;

use React\EventLoop\Loop;
use React\Stream\ReadableStreamInterface;
use Sapl\Pep\Streaming\Granted;
use Sapl\Pep\Streaming\SuspendedReason;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ServerEvent;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

/**
 * Renders a controller result that is not already a Response. An enforced item
 * stream becomes a server-sent-event response that drains it on the event loop;
 * any other value (array, scalar, null) becomes a JSON response. This is where
 * SSE lives: the SAPL library returns only a generic enforced stream, and the
 * application chooses how to present it.
 */
final class ResultViewSubscriber implements EventSubscriberInterface
{
    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::VIEW => 'onView'];
    }

    public function onView(ViewEvent $event): void
    {
        $result = $event->getControllerResult();
        if ($result instanceof ReadableStreamInterface) {
            $event->setResponse($this->sse($result));

            return;
        }
        if ($result instanceof JsonResponse) {
            return;
        }
        $event->setResponse(new JsonResponse($result));
    }

    private function sse(ReadableStreamInterface $stream): EventStreamResponse
    {
        $response = new EventStreamResponse();
        $response->setCallback(static function (EventStreamResponse $sse) use ($stream): void {
            $loop = Loop::get();
            $stream->on('data', static function (mixed $value) use ($sse): void {
                $sse->sendEvent(new ServerEvent(self::frame($value)));
            });
            $stream->on('error', static function (Throwable $error) use ($sse, $loop): void {
                $sse->sendEvent(new ServerEvent(self::encode(['type' => 'ACCESS_DENIED'])));
                $loop->stop();
            });
            $stream->on('end', static function () use ($loop): void {
                $loop->stop();
            });
            // A periodic keepalive comment forces a write so a client disconnect is
            // detected promptly even during a suspend window with no data frames,
            // releasing the connection instead of blocking until the next boundary.
            $loop->addPeriodicTimer(0.5, static function () use ($sse, $stream, $loop): void {
                $sse->sendEvent(new ServerEvent(data: '', comment: 'keepalive'));
                if (1 === connection_aborted()) {
                    $stream->close();
                    $loop->stop();
                }
            });
            $loop->run();
        });

        return $response;
    }

    private static function frame(mixed $value): string
    {
        return self::encode(match (true) {
            $value instanceof Granted => ['type' => 'ACCESS_GRANTED'],
            $value instanceof SuspendedReason => ['type' => 'ACCESS_SUSPENDED'],
            default => $value,
        });
    }

    private static function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
