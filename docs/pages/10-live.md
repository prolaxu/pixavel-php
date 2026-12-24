# Live updates

Somebody else changes an order, and it changes on every screen that shows it.

## Say what a page listens to

```php
class OrderPage extends Page
{
    public string $load = 'api/orders/{{params.id}}';
    public array $listen = ['orders.{{params.id}}'];
}
```

## Say when it has changed

Anywhere in your code, such as in a model's `saved` event:

```php
Pixavel::changed("orders.{$order->id}", 'orders');
```

Open pages that listen to one of these topics load their data and lists again. No data is sent with it, only the name of the topic, so nobody sees more than your API gives them.

## Set it up

It uses the broadcasting Laravel has. With Reverb:

```sh
php artisan install:broadcasting
php artisan reverb:start
```

`pixavel_kit` connects by itself. With Pusher, set `BROADCAST_CONNECTION=pusher` and nothing else.

To keep even the names of topics private, set `live.private` in `config/pixavel.php` and say who may listen in `routes/channels.php`:

```php
Broadcast::channel('pixavel.orders.{id}', fn (User $user, int $id) => $user->can('view', Order::find($id)));
```

## New pages at once

An app looks for changed pages when it starts, and every five minutes at most after that. To tell every open app right after a deploy:

```sh
php artisan pixavel:changed
```

A page somebody is filling in is never taken away from them.

## Without a socket server

`public int $every = 10;` loads a page's data again every ten seconds, as long as somebody is looking at it.
