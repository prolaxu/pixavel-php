# State

State is what a page remembers while it is open. Fields keep theirs by themselves. Declare anything else in `state()`.

```php picture=state-counter
class CounterPage extends Page
{
    public function state(): array
    {
        return ['qty' => 1, 'open' => true, 'lines' => [['name' => 'Tea'], ['name' => 'Cup']]];
    }

    public function body(): array
    {
        return [
            Ui::row([
                Ui::text('Quantity: {{state.qty}}')->grow(),
                Ui::button('+')->set('qty', Expr::path('state.qty')->plus(1)),
            ]),
            Ui::button('Details', 'outlined')->toggle('open'),
            Ui::text('More about it')->showIf('open'),
            Ui::each('state.lines', Ui::row([
                Ui::text('{{item.name}}')->grow(),
                Ui::button('Remove', 'text')->remove('lines'),
            ])),
            Ui::button('Add a line', 'tonal')->append('lines', ['name' => 'New']),
        ];
    }
}
```

## Changing it

| To | Write |
|---|---|
| Set a value | `->set('step', 2)` |
| Add or subtract | `->set('qty', Expr::path('state.qty')->plus(1))` |
| Turn on or off | `->toggle('open')` |
| Add to a list | `->append('lines', [...])` |
| Remove this row | `->remove('lines')` |
| Move this row up | `->move('lines', -1)` |

One word means `state.` in front of it. Whatever shows that value is drawn again, and nothing else.

## Where values live

| Path | Lives |
|---|---|
| `state.…` | As long as the page is open |
| `shared.…` | As long as the app runs, on every page |
| `params.…` | How the page was opened |
| `data.…` | What `$load` got |

## For every page

A cart is needed on many pages. Declare it once, in a service provider:

```php
Pixavel::shared(['cart' => []], keep: ['cart']);   // keep: also after a restart
```

Then use it with its full path: `->append('shared.cart', [...])`, `{{shared.cart}}`.

Never put a token or password in `shared`. That storage is not a safe.

## Values in a text

`{{state.name}}` puts a value into any text. For anything more there is `Expr`:

```php picture=state-expr
Ui::text(Expr::path('state.total')->format('number')),
Ui::badge(Expr::path('state.stock')->above(0)->then('In stock', 'Sold out'))
    ->tones(['In stock' => Tone::Success, 'Sold out' => Tone::Danger]),
Ui::text('Only for members')->when(Expr::path('state.kind')->is('member')),
```

```json for=state-expr
{"state": {"total": 12500, "stock": 4, "kind": "member"}}
```
