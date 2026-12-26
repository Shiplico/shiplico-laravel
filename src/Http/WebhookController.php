<?php

namespace Shiplico\Laravel\Http;

use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Shiplico\Exception\SignatureVerificationException;
use Shiplico\Laravel\DeliveryModes;
use Shiplico\Laravel\Events\ShiplicoEvent;
use Shiplico\Laravel\Events\WebhookReceived;
use Shiplico\Webhook;
use Shiplico\WebhookEvent;

/**
 * Checks a message of Shiplico, then gives it to the listeners once.
 *
 * @internal
 */
final class WebhookController
{
    public function __invoke(Request $request, Config $config, Cache $cache, Dispatcher $events, Container $container): Response
    {
        /** @var array<string, list<string>> $headers */
        $headers = $request->headers->all();

        try {
            $message = Webhook::constructEvent($request->getContent(), $headers, (string) $config->get('shiplico.webhook.secret'));
        } catch (SignatureVerificationException $exception) {
            return new Response($exception->getMessage(), 401);
        }

        $store = $cache->store($config->get('shiplico.webhook.store'));
        $key = 'shiplico:webhook:'.$message->id;
        if (! $store->has($key)) {
            // Before the listeners, so they find the new modes.
            if ($message->type === WebhookEvent::DELIVERY_MODES_UPDATED) {
                $container->make(DeliveryModes::class)->refresh();
            }

            $events->dispatch(new WebhookReceived($message));
            if ($event = ShiplicoEvent::for($message)) {
                $events->dispatch($event);
            }

            // After the listeners: when one of them fails, the next attempt must reach it.
            // Shiplico sends a message again for almost six hours.
            $store->put($key, true, 86400);
        }

        return new Response(status: 204);
    }
}
