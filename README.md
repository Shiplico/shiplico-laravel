# Shiplico for Laravel

[![CI](https://github.com/Shiplico/shiplico-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-laravel/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-laravel)](LICENSE)

This package gives the client of the [Shiplico PHP SDK](https://github.com/Shiplico/shiplico-sdk-php) to a Laravel application. It also receives the webhooks of Shiplico and turns them into Laravel events.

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

