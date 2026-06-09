<?php

declare(strict_types=1);

namespace App\Streaming;

use React\EventLoop\Loop;
use React\Stream\ReadableStreamInterface;
use React\Stream\ThroughStream;

/**
 * Produces a heartbeat item stream: a `{seq, ts}` record every two seconds on the
 * shared event loop. The periodic timer is cancelled when the stream closes, so a
 * client disconnect or a policy termination stops the source. This is the
 * protected resource the streaming endpoints enforce; it carries no enforcement
 * itself.
 */
final class Heartbeat
{
    private function __construct()
    {
    }

    public static function source(): ReadableStreamInterface
    {
        $stream = new ThroughStream();
        $sequence = 0;
        $timer = Loop::get()->addPeriodicTimer(2.0, static function () use ($stream, &$sequence): void {
            $stream->write(['seq' => $sequence, 'ts' => gmdate('Y-m-d\TH:i:s\Z')]);
            ++$sequence;
        });
        $stream->on('close', static function () use ($timer): void {
            Loop::get()->cancelTimer($timer);
        });

        return $stream;
    }
}
