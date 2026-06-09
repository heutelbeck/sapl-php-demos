<?php

declare(strict_types=1);

namespace App\Service;

use App\Streaming\Heartbeat;
use React\Stream\ReadableStreamInterface;
use Sapl\Symfony\StreamEnforce;

/**
 * Service-layer StreamEnforce. The attribute sits on the domain method, which
 * returns the enforced item stream; a thin controller renders it. Not final, so the
 * compiler-pass proxy can extend it. One endpoint suffices to demonstrate streaming
 * enforcement at the service layer; the three Mealy behaviours are already shown by
 * the controller-layer streaming endpoints. Shares the streaming policy with them.
 */
class StreamingService
{
    #[StreamEnforce(action: 'stream:suspend', resource: 'heartbeat', signalTransitions: true, pauseRapDuringSuspend: true)]
    public function observedSuspending(): ReadableStreamInterface
    {
        return Heartbeat::source();
    }
}
