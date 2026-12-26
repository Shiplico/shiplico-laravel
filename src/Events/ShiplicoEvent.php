<?php

namespace Shiplico\Laravel\Events;

use DateTimeImmutable;
use Shiplico\WebhookEvent;

abstract class ShiplicoEvent
{
    /**
     * @param  string  $id  stays the same when Shiplico sends the message again
     * @param  array<string, mixed>  $data
     */
    final public function __construct(
        public readonly string $id,
        public readonly DateTimeImmutable $timestamp,
        public readonly array $data,
    ) {}

    /**
     * @internal
     */
    public static function for(WebhookEvent $event): ?self
    {
        $class = match ($event->type) {
            WebhookEvent::LABEL_CREATED => LabelCreated::class,
            WebhookEvent::LABEL_REFUSED => LabelRefused::class,
            WebhookEvent::LABEL_CANCELLED => LabelCancelled::class,
            WebhookEvent::RETURN_CREATED => ReturnCreated::class,
            WebhookEvent::BATCH_COMPLETED => BatchCompleted::class,
            WebhookEvent::DELIVERY_MODES_UPDATED => DeliveryModesUpdated::class,
            default => null,
        };

        return $class ? new $class($event->id, $event->timestamp, $event->data) : null;
    }
}
