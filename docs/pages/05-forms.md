# Forms

`Ui::field('name')` keeps its value in `state.name`, is called "Name", and is sent by `Ui::submit()`.

## Text

```php picture=form-text
Ui::field('name')->required()->max(60),
Ui::email()->required(),
Ui::password(),
Ui::phone(),
Ui::number('amount')->min(1),
Ui::textarea('note'),
```

## Choices

```php picture=form-choice
Ui::select('town', ['ktm' => 'Kathmandu', 'pkr' => 'Pokhara']),
Ui::radio('pay', ['cash' => 'Cash', 'card' => 'Card'], 'Pay with')->default('cash'),
Ui::chips('size', ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'])->default('m'),
Ui::toggle('gift', 'It is a gift')->default(true),
Ui::check('terms', 'I agree to the terms')->accepted(),
```

`multiple: true` allows any number of them, and state then holds a list.

## Dates, numbers and files

```php picture=form-more
Ui::date('day')->required(),
Ui::time('at', 'Time'),
Ui::counter('guests', min: 1)->default(2),
Ui::slider('discount', max: 50, suffix: ' %')->default(20),
Ui::file('invoice'),
```

## One of thousands

`lookup` searches your API while the person types, and keeps the whole record. `submit()` sends its `id`.

```php picture=form-lookup tap=Customer
Ui::lookup('customer', 'api/customers', subtitle: 'town')->required(),
```

```json for=form-lookup
{"height": 480, "api": {"api/customers": [{"id": 1, "name": "Sita Sharma", "town": "Pokhara"}, {"id": 2, "name": "Ram Thapa", "town": "Kathmandu"}, {"id": 3, "name": "Mina Rai", "town": "Dharan"}]}}
```

## Rules

| Rule | |
|---|---|
| `->required()` | With a condition: `->required(Expr::path('state.kind')->is('firm'))` |
| `->min(3)` `->max(60)` | Letters of a text, the amount of a number, the choices of a list |
| `->same('password')` | Written twice |
| `->after('from')` `->before('until')` | Dates |
| `->accepted()` | Has to be on |
| `->rule('integer')` `digits:4` `url` | By name |
| `->messages(['digits' => 'A VAT number has 9 digits.'])` | In your words |

They spare the person a round trip. **Your API checks everything again**, and what it finds with a 422 shows under the field.

## Show a field only sometimes

```php picture=form-showif
Ui::toggle('notify', 'Tell customers')->default(true),
Ui::textarea('message')->showIf('notify'),
```

A hidden field is not checked, but `submit()` sends it as well. `->notSent()` keeps one out.

## In steps

```php picture=form-steps
Ui::steps([
    'You' => Ui::column([Ui::field('name')->required(), Ui::phone()]),
    'Address' => Ui::column([Ui::field('street'), Ui::field('town')]),
    'Done' => Ui::text('Is everything right?'),
], done: 'Send')->submit('api/orders')->success('Sent'),
```

Each step is checked before the next. A mistake the server finds opens the step it is in.

## Rows

Say where each row keeps its value:

```php picture=form-rows
class InvoicePage extends Page
{
    public function state(): array
    {
        return ['lines' => [['name' => 'Tea', 'qty' => '2', 'price' => '350'], ['name' => 'Cup', 'qty' => '6', 'price' => '120']]];
    }

    public function body(): array
    {
        return [
            Ui::each('state.lines', Ui::row([
                Ui::field('state.lines.{{index}}.name', 'Name')->grow(),
                Ui::field('state.lines.{{index}}.qty', 'Qty', keyboard: 'number')->grow(),
                Ui::button('×', 'text')->remove('lines'),
            ])),
            Ui::button('Add a line', 'tonal')->append('lines', ['name' => '', 'qty' => '1', 'price' => '0']),
            Ui::row([Ui::heading('Total')->grow(), Ui::title(Expr::path('state.lines')->sum('qty', 'price'))->number()]),
            Ui::button('Save')->post('api/invoices', ['lines' => '{{state.lines}}'])->back(),
        ];
    }
}
```

Totals are for showing. Work out what counts on your server.

## Change a record

With `$fill`, one page makes a new record and changes an old one:

```php
class OfferFormPage extends Page
{
    public string $fill = 'api/offers/{{params.id}}';   // left out when it is opened without an id

    public function body(): array
    {
        return [
            Ui::field('name')->required(),
            Ui::submit('Save', 'api/offers', with: ['id' => '{{params.id}}'])->back(),
        ];
    }
}
```
