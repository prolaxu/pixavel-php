# Pages

A page is a class with a `body()`. Its class name is its name: `OfferFormPage` is `offer-form`.

## One record

`$load` gets the data. Whatever your API gives as `data` can be read as `{{data.…}}`.

```php picture=page-order
class OrderPage extends Page
{
    public string $title = 'Order';
    public string $load = 'api/orders/{{params.id}}';

    public function body(): array
    {
        return [
            Ui::title('{{data.customer}}'),
            Ui::badge('{{data.status}}')->tones(['sent' => Tone::Success]),
            Ui::each('data.lines', Ui::tile('{{item.name}}', '{{item.qty}} pieces')),
            Ui::button('Call')->native('open', ['url' => 'tel:{{data.phone}}']),
        ];
    }
}
```

```json for=page-order
{"params": {"id": 7}, "api": {"api/orders/7": {"customer": "Sita Sharma", "status": "sent", "phone": "9800000000", "lines": [{"name": "Ilam tea", "qty": 2}, {"name": "Clay cup", "qty": 6}]}}}
```

Open it from another page with `->opens('order', ['id' => '{{item.id}}'])`.

## What a page can say

| Property | Without it |
|---|---|
| `string $title` | From the name: "Offer form" |
| `string $name` | From the class. Renaming the class then renames the page |
| `string $load` | Nothing is loaded |
| `string $fill` | The form begins empty. With it, the answer's `data` fills the fields |
| `string $permission` | Everybody who can reach the page may open it |
| `bool $guest` | Only people who are signed in, if the app has a login |
| `bool $confirmLeave` | The person can leave without being asked |
| `int $every` | Nothing loads again by itself |
| `array $listen` | The same. See [Live updates](live.html) |

Each is a method as well, such as `title()`, for a value that has to be worked out.

## Buttons at the top and the bottom

```php picture=page-actions
class ProductPage extends Page
{
    public string $title = 'Product';

    public function body(): array
    {
        return [Ui::title('Ilam tea'), Ui::text('Picked in spring, 200 g.')];
    }

    // At the top right
    public function actions(): array
    {
        return [Ui::button('Edit', 'text')->opens('product-form')];
    }

    // Stays at the bottom
    public function footer(): Node
    {
        return Ui::button('Add to cart')->append('shared.cart', ['id' => '{{params.id}}']);
    }
}
```

```json for=page-actions
{"shared": {"cart": []}, "params": {"id": 1}, "height": 420}
```

## Who may open it

`$permission` asks Laravel's Gate, and `authorize($user)` lets you decide for yourself.

**This hides the page and nothing more.** Check permissions in your API as well.

## Before a deploy

```sh
php artisan pixavel:check
```

It builds every page and fails on a mistake, such as state that does not exist. In production, a broken page is reported and left out, and the rest of the app stays open.
