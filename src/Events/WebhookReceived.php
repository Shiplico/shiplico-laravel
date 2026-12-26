<?php

namespace Shiplico\Laravel\Events;

use Shiplico\WebhookEvent;

/**
 * Any message of Shiplico, also of a type that this package does not know yet.
 */
final class WebhookReceived
{
    public function __construct(
        public readonly WebhookEvent $event,
    ) {}
}
