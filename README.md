# Pixavel for PHP

Write Flutter pages in PHP. One page of an app you already have, or the whole app.
The app draws them with [pixavel-dart](https://github.com/prolaxu/pixavel-dart).

```php
class OffersPage extends Page
{
    public function name(): string { return 'offers'; }

    public function title(): string { return 'Offers'; }

    public function state(): array { return ['search' => '']; }

    public function body(): Node
    {
        return Ui::list('api/offers',
            query: ['search' => '{{state.search}}'],
            header: Ui::field('state.search', hint: 'Search', icon: 'search'),
            item: Ui::tile('{{item.name}}', '{{item.price}}')
                ->onTap(Action::navigate('offer', ['id' => '{{item.id}}'])),
        );
    }
}
```

## Laravel

```sh
composer require prolaxu/pixavel
php artisan vendor:publish --tag=pixavel-config
php artisan make:pixavel-page Offers
```

Add the page to `pages` in `config/pixavel.php`, and your guard to `middleware`, such as
`['api', 'auth:sanctum']`. The app reads `api/pixavel/manifest` and `api/pixavel/pages/{name}`.

Run `php artisan pixavel:check` before a deploy. It builds every page and fails on a mistake,
such as state that does not exist. In production, a broken page is reported and left out, and the
rest of the app stays open.

## Any other PHP

```php
$pixavel = (new Pixavel)->register(OffersPage::class);
$reply = $pixavel->handle('pages/offers', $_SERVER['HTTP_IF_NONE_MATCH'] ?? null, $user);
// $reply->status, $reply->headers, $reply->body
```

`examples/shop` is a shop in two files, and `examples/store` one with people who sign in.

## State

| Path | Lives |
|---|---|
| `state.…` | As long as the page is open. Declare it in `state()` |
| `shared.…` | As long as the app runs, on every page. Declare it with `Pixavel::shared()` |
| `params.…` | How the page was opened: `Action::navigate('offer', ['id' => 7])` |

```php
Pixavel::shared(['cart' => []], keep: ['cart']);   // keep: also after a restart
```

Never put a token or password in `shared`. That storage is not a safe.

## Who may see a page

Override `permission()` to name one, or `authorize($user)` to decide for yourself.
**This hides the page and nothing more.** Check permissions in your API as well.

## Actions

```php
Ui::button('Save', loading: Expr::path('state.saving'))->onTap(
    Action::post('api/offers', ['form' => '{{state.form}}'])
        ->validate()                       // checks the fields first
        ->loading('state.saving')          // and ignores a second tap
        ->then(Action::toast('Saved'), Action::back()),
);
```

Steps run in order, and a failed request stops the ones after it. A Laravel 422 shows under
its fields by itself. Requests go only to your own API, because they carry the user's token.

A form inside a list of rows: `Ui::field('state.lines.{{index}}.qty')`, with `Action::append()`
and `Action::remove()` to add and remove a row.

## Forms

| Piece | For |
|---|---|
| `field` | Text, numbers, passwords (`secret`), long text, with `prefix`, `suffix` and `limit` |
| `select` `radio` `chips` | One of a list, or many. The options may come from state |
| `lookup` | One record of thousands: it searches your API |
| `date` `time` `toggle` `check` `slider` `counter` `file` | What they say. For `file` the app opens its own picker |
| `steps` | A form in steps. Each is checked before the next, and a hidden one is left out |
| `tabs` | A mistake opens the tab it is in, also one nobody opened |

Rules: `required` `accepted` `min` `max` `number` `integer` `digits` `email` `url` `same` `after`
`before`. A rule may look at another field: `'after:{{state.form.from}}'`. Change what is said with
`->messages(['digits' => 'A VAT number has 9 digits.'])`. Your API checks everything again.

A form in a popup edits a copy, so that cancelling changes nothing:

```php
Ui::tile('{{item.name}}')->onTap(
    Action::set('state.draft', '{{item}}'),
    Action::sheet(Ui::column([                       // or Action::dialog(..., full: true)
        Ui::field('state.draft.name', 'Name', rules: ['required']),
        Ui::button('Keep')->onTap(
            Action::set('state.contacts.{{index}}', '{{state.draft}}')->validate()->then(Action::back()),
        ),
    ]), confirmLeave: true),                         // asks before throwing changes away
);
```

`confirmLeave()` on a page does the same for the page. A form may be data as well: an `each()`
over your questions with `Ui::field('state.answers.{{item.key}}')`. For a draft that survives a
restart, keep the form in `shared`.

Totals follow while typing: `Expr::path('state.lines')->sum('qty', 'price')`, and `plus`,
`minus`, `times`, `dividedBy` and `round`. They are for showing. Work out what counts on your server.

## Tables

```php
Ui::table('api/products', [
    Ui::col('Name', '{{item.name}}', sort: 'name'),
    Ui::col('Price', Expr::path('item.price')->format('money'), sort: 'price', align: 'end'),
    Ui::col('', Ui::badge('{{item.status}}')),
], select: 'state.picked')->onTap(Action::navigate('product', ['id' => '{{item.id}}']));
```

Headings and the first column stay in sight, and on a phone too narrow for the columns each row
becomes a card. Your API gets `sort=price`, or `sort=-price` for the highest first, next to the
page. **Sort only by fields you know**, as anybody can send another. `select` keeps the ids of the
rows that were chosen.

With `Expr::path('state.rows')` in place of the address it shows a list the page has already, sorts
it by itself, and may stand anywhere in a page.

## Home pages and charts

```php
Ui::carousel(Expr::path('state.offers'), Ui::cover('{{item.image}}', [Ui::text('{{item.title}}')]), every: 5),
Ui::chart('line', Expr::path('state.months'), 'month', ['sales' => 'Sales', 'costs' => 'Costs'], 'money'),
```

`cover` is a picture with words over it. A chart is a `line` for a course over time, `column` for
amounts, `bar` for names that are words, or `donut` for the parts of a whole. Touching one tells
its numbers.

## Live pages and pickers

A page can stay live: `every()` returns the seconds after which its data and lists load again
while somebody is looking at it.

A picker is a sheet with a list in it, or another page. Both give back a result:

```php
Action::sheet(Ui::list('api/customers', Ui::tile('{{item.name}}')->onTap(Action::back('{{item}}'))))
    ->into('state.customer');
```

## Your own pieces, steps and rules

A part you use often is a function that returns a piece. For something new in the app, name it
here and draw it there (see pixavel-dart, "Add your own"):

```php
Ui::macro('price', fn ($amount) => Ui::piece('price', ['amount' => $amount]));
Action::macro('vibrate', fn (int $ms) => Action::make('vibrate', ['ms' => $ms]));
Expr::macro('total', fn (string $list, string ...$fields) => Expr::op('total', Expr::path($list), ...$fields));
Ui::rule('phone');

Ui::price('{{item.price}}')->onTap(Action::vibrate(50));
Ui::field('state.phone', rules: ['required', 'phone']);
```

`->fallback(...)` says what an older app shows instead. Tones, text styles and spaces take a
string or number of your own next to the enums. `options()` on a page goes to the app's
`buildPage`. No class is final, so you can also extend them.

## A whole app

```php
Pixavel::app(App::make('Shop', home: 'offers')
    ->tab('offers', 'Offers', 'tag')
    ->tab('cart', 'Cart', 'cart')
    ->theme('#0F766E'));
```

### People who sign in

Add `->login('login')` to the app, and let that page say `guest(): true`, as well as others that open
without an account, such as registering:

```php
Action::post('api/login', ['email' => '{{state.email}}', 'password' => '{{state.password}}'])
    ->validate()
    ->then(Action::signIn('{{event.token}}', '{{event.user.id}}', ['me' => '{{event.user}}']));

Action::post('api/logout')->then(Action::signOut());     // so that the token ends everywhere
```

A token that lives for minutes is safer than one that lives for months. Give a second one along with
it, and the app gets a new token when the old one has run out, without the person noticing:

```php
Action::signIn('{{event.token}}', '{{event.user.id}}', ['me' => '{{event.user}}'],
    refresh: '{{event.refresh_token}}', refreshUrl: 'api/refresh')
```

The app posts `{"refresh_token": "…"}` there. Answer with `token`, and a new `refresh_token` if you change
it every time, or with a 401 to end the session. Your API must answer 401 to a token that has run
out. For the pages, the Laravel routes do so; without Laravel, tell `handle()` with `sentToken`.

Your API gives the token and checks it, for example with Sanctum. The addresses of the pages must
then be open to guests and still know who asks. In Laravel, keep `middleware` at `['api']` and set
`guard` to `sanctum` in `config/pixavel.php`. A guest is given the guest pages and no others.
Limit how often somebody may try to sign in, as Laravel's `throttle` does.

## Limits

- A new kind of widget or phone feature needs a new version of the app.
- Pages have conditions and sums, not logic. Leave the rest to your API, or add an operation.
- Use `Ui::each()` for tens of rows and `Ui::list()` or `Ui::table()` for anything longer. `each()` builds every
  row at once, so a long one is slow to open.

## Development

`composer check` runs the style check, static analysis and the tests.
