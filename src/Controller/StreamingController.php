<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\StreamingService;
use App\Streaming\Heartbeat;
use React\Stream\ReadableStreamInterface;
use Sapl\Symfony\StreamEnforce;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Streaming enforcement at both layers, in one controller. The three
 * `#[StreamEnforce]` actions enforce at the controller layer (the attribute sits on
 * the action). The final action carries no attribute: it delegates to
 * {@see StreamingService}, where the enforcement attribute lives, demonstrating
 * service-layer streaming. Either way the controller returns the enforced item
 * stream and the view renderer presents it as server-sent events.
 */
final class StreamingController
{
    public function __construct(
        private readonly StreamingService $streaming,
    ) {
    }

    #[Route('/api/streaming/heartbeat/till-denied', methods: ['GET'])]
    #[StreamEnforce(action: 'stream:terminate', resource: 'heartbeat')]
    public function tillDenied(): ReadableStreamInterface
    {
        return Heartbeat::source();
    }

    #[Route('/api/streaming/heartbeat/silent-suspending', methods: ['GET'])]
    #[StreamEnforce(action: 'stream:suspend', resource: 'heartbeat', pauseRapDuringSuspend: true)]
    public function silentSuspending(): ReadableStreamInterface
    {
        return Heartbeat::source();
    }

    #[Route('/api/streaming/heartbeat/observed-suspending', methods: ['GET'])]
    #[StreamEnforce(action: 'stream:suspend', resource: 'heartbeat', signalTransitions: true, pauseRapDuringSuspend: true)]
    public function observedSuspending(): ReadableStreamInterface
    {
        return Heartbeat::source();
    }

    #[Route('/api/services/streaming/heartbeat/observed-suspending', methods: ['GET'])]
    public function serviceObservedSuspending(): ReadableStreamInterface
    {
        return $this->streaming->observedSuspending();
    }
}
