<?php

namespace Shiplico\Laravel\Tests;

use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use RuntimeException;
use Shiplico\Laravel\Events\LabelCreated;
use Shiplico\Laravel\Events\WebhookReceived;
use Shiplico\Laravel\ShiplicoServiceProvider;

final class PackageTest extends TestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    /** @var list<string> */
    private array $calls = [];

    protected function getPackageProviders($app): array
    {
        return [ShiplicoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('shiplico.key', 'shiplico_test');
        $app['config']->set('shiplico.locale', 'fr');
        $app['config']->set('shiplico.webhook.secret', self::SECRET);
        $app['config']->set('cache.default', 'array');
    }

    public function test_a_message_reaches_the_listeners_once(): void
    {
        $this->listen();

        $this->assertSame(204, $this->receive());
        $this->assertSame(204, $this->receive());
        $this->assertSame(['any label.created', 'label 6A123'], $this->calls);

        $this->receive('msg_2');
        $this->assertCount(4, $this->calls);
    }

    public function test_a_message_comes_back_after_a_failure(): void
    {
        $fails = true;
        Event::listen(function (LabelCreated $event) use (&$fails) {
            if ($fails) {
                throw new RuntimeException('The listener fails.');
            }
            $this->calls[] = $event->id;
        });

        $this->assertSame(500, $this->receive());
        $fails = false;
        $this->assertSame(204, $this->receive());
        $this->assertSame(['msg_1'], $this->calls);
    }

    public function test_an_unknown_type_is_still_announced(): void
    {
        $this->listen();

        $this->assertSame(204, $this->receive(type: 'something.new'));
        $this->assertSame(['any something.new'], $this->calls);
    }

    public function test_a_bad_signature_is_refused(): void
    {
        $this->listen();

        $this->assertSame(401, $this->receive(secret: 'whsec_c2VjcmV0'));
        $this->assertSame([], $this->calls);
    }

    private function listen(): void
    {
        Event::listen(function (WebhookReceived $event) {
            $this->calls[] = 'any '.$event->event->type;
        });
        Event::listen(function (LabelCreated $event) {
            $this->calls[] = 'label '.$event->data['trackingNumber'];
        });
    }

    private function receive(string $id = 'msg_1', string $type = 'label.created', string $secret = self::SECRET): int
    {
        $body = (string) json_encode(['type' => $type, 'timestamp' => '2026-12-25T09:30:00+00:00', 'data' => ['trackingNumber' => '6A123']]);
        $time = time();
        $signature = base64_encode(hash_hmac('sha256', "$id.$time.$body", (string) base64_decode(substr($secret, 6)), true));

        return $this->call('POST', '/shiplico/webhook', server: [
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => (string) $time,
            'HTTP_WEBHOOK_SIGNATURE' => "v1,$signature",
            'CONTENT_TYPE' => 'application/json',
        ], content: $body)->getStatusCode();
    }
}
