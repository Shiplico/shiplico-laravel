# Shiplico for Laravel

[![CI](https://github.com/Shiplico/shiplico-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-laravel/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-laravel)](LICENSE)

This package gives the client of the [Shiplico PHP SDK](https://github.com/Shiplico/shiplico-sdk-php) to a Laravel application. It covers the two parts of a delivery:

- **At the checkout**: your buyers see the carriers of the shop, with the delay and the price for their address.
- **After the payment**: Shiplico gets the order, checks the address and makes the label.

The package also receives the webhooks of Shiplico and turns them into Laravel events.

The API cannot create a label: a person confirms each batch in Shiplico.

## Requirements

- Laravel 12 or 13
- PHP 8.2 or later
- A Shiplico plan that includes the API: Pro, Business or Scale

## Installation

```bash
composer require shiplico/shiplico-laravel
```

Create a key under **API keys** in Shiplico. Keep it on your server: it opens the whole shop. Put the key in `.env`:

```dotenv
SHIPLICO_KEY=
```

## Calls to the API

```php
use Shiplico\ShiplicoClient;

public function store(ShiplicoClient $shiplico)
{
    $shiplico->orders->send('1001', ['reference' => 'CMD-1001']);
}
```

The [SDK](https://github.com/Shiplico/shiplico-sdk-php) describes each call.

### Checkout

The merchant chooses the delivery modes, their countries and their prices under **Delivery modes** in Shiplico. Your checkout shows the ones that go to the buyer. The weight is in grams, and the amounts are in cents.

```php
use Shiplico\DeliveryMode;
use Shiplico\Laravel\DeliveryModes;

public function delivery(DeliveryModes $modes, Cart $cart)
{
    return collect($modes->all())
        ->map(fn (DeliveryMode $mode) => [
            'name' => $mode->name,
            'carrier' => $mode->carrierName,
            'delay' => $mode->description,
            'price' => $mode->priceFor($cart->country, $cart->weight, $cart->amount, $cart->postal_code),
        ])
        ->whereNotNull('price')
        ->values();
}
```

`priceFor()` gives `null` when the mode does not go to the country, or when the cart is too heavy. The price is 0 when the goods reach the amount of the free delivery. Show only the modes in the currency of the cart. The price does not include the customs duties of the destination country.

The cache of Laravel keeps a copy for one day, so the checkout does not wait for the API. When the API does not answer, the checkout keeps the old modes. The package reads the modes again when the [webhook](#webhooks) `delivery_modes.updated` arrives.

When the buyer pays, send the `name` of the mode in the field `deliveryMode` of the order: Shiplico then knows the carrier and the service of the label.

### Pickup points

When the buyer chose a service with a pickup point, your page can show the points near their address. The weight is in grams.

```php
Route::get('/pickup-points', fn (Request $request, ShiplicoClient $shiplico) => response()->json(
    $shiplico->pickupPoints->list([
        'deliveryMode' => 'Pickup point',
        'country' => 'FR',
        'postalCode' => $request->string('postalCode')->toString(),
        'weight' => 1600,
    ]),
));
```

Save the choice of the buyer, then send its `id` and its `network` in the fields `pickupPoint` and `pickupNetwork` of the order. The delivery mode is the one of your shop. A delivery rule in Shiplico must link it to a service with a pickup point.

## Webhooks

The package adds the route `/shiplico/webhook`. In Shiplico, open **Webhooks** and add the address `https://<your application>/shiplico/webhook`. Copy the secret into `SHIPLICO_WEBHOOK_SECRET`. Without the secret, every message is refused.

Then listen to an event:

```php
use Illuminate\Contracts\Queue\ShouldQueue;
use Shiplico\Laravel\Events\LabelCreated;

class SaveTrackingNumber implements ShouldQueue
{
    public function handle(LabelCreated $event): void
    {
        // $event->data['order']['id'], $event->data['trackingNumber']
    }
}
```

The events are `LabelCreated`, `LabelRefused`, `LabelCancelled`, `ReturnCreated`, `BatchCompleted` and `DeliveryModesUpdated`. `WebhookReceived` comes for every message, also for the test message `ping`.

Shiplico waits 5 seconds for the answer, so put long work in a queue. When a listener fails, the answer is an error and Shiplico sends the message again, for almost six hours. After a success, the cache remembers the message for one day, and a repeat is ignored. Two servers must share this memory.

When `simulated` is `true` in the data, the label is a specimen: do not send its number to the buyer.

## Configuration

```bash
php artisan vendor:publish --tag=shiplico-config
```

The file `config/shiplico.php` sets the language of the problems, the number of attempts, the path of the webhooks and the cache store.

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/pint
```

### Release

The commits follow [Conventional Commits](https://www.conventionalcommits.org/). To publish a version, merge `main` into `stable`:

```bash
git switch stable
git merge main
git push
```

GitHub runs the tests, chooses the number from the commits, writes the changelog and creates the release. Packagist reads the new version from its tag.

## License

The package is available under the [MIT License](LICENSE).
