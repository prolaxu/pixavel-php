# Lists and tables

## A list from your API

```php picture=list-basic
Ui::list('api/customers', Ui::tile('{{item.name}}', '{{item.town}}')->opens('customer', ['id' => '{{item.id}}'])),
```

```json for=list-basic
{"height": 300, "api": {"api/customers": [{"id": 1, "name": "Sita Sharma", "town": "Pokhara"}, {"id": 2, "name": "Ram Thapa", "town": "Kathmandu"}, {"id": 3, "name": "Mina Rai", "town": "Dharan"}]}}
```

It loads page by page while the person scrolls, and draws only the rows on screen. Laravel's `paginate()` gives what it needs.

## Search and filter

What `query` reads from state is sent along, and a change loads the list again:

```php picture=list-search
class CustomersPage extends Page
{
    public function state(): array
    {
        return ['search' => '', 'town' => 'all'];
    }

    public function body(): array
    {
        return [
            Ui::list('api/customers', Ui::tile('{{item.name}}', '{{item.town}}'),
                query: ['search' => '{{state.search}}', 'town' => '{{state.town}}'],
                header: Ui::column([
                    Ui::field('search', icon: 'search'),
                    Ui::chips('town', ['all' => 'All', 'pkr' => 'Pokhara', 'ktm' => 'Kathmandu'], label: ''),
                ]),
                empty: Ui::empty('Nobody found', icon: 'users'),
            ),
        ];
    }
}
```

```json for=list-search
{"height": 440, "api": {"api/customers": [{"id": 1, "name": "Sita Sharma", "town": "Pokhara"}, {"id": 2, "name": "Ram Thapa", "town": "Kathmandu"}]}}
```

## A grid

```php picture=list-grid
Ui::list('api/products', Ui::card([Ui::image('{{item.image}}', height: 90), Ui::text('{{item.name}}')]), columns: 2),
```

```json for=list-grid
{"height": 380, "api": {"api/products": [{"id": 1, "name": "Ilam tea", "image": "/1.jpg"}, {"id": 2, "name": "Clay cup", "image": "/2.jpg"}, {"id": 3, "name": "Tea pot", "image": "/3.jpg"}, {"id": 4, "name": "Honey", "image": "/4.jpg"}]}}
```

## A list that is there already

`each()` repeats a piece for a short list in state, such as the lines of an order. It draws every row at once, so keep it to tens of rows.

```php picture=list-each
Ui::each('data.lines', Ui::row([Ui::text('{{item.name}}')->grow(), Ui::text('{{item.qty}}')])),
```

```json for=list-each
{"data": {"lines": [{"name": "Ilam tea", "qty": 2}, {"name": "Clay cup", "qty": 6}]}}
```

## A table

```php picture=table-wide
Ui::table('api/orders')
    ->col('customer')->sortable()
    ->col('total')->number()->sortable()
    ->col('at', 'Day')->date()
    ->col('status')->badge(['sent' => Tone::Success, 'late' => Tone::Danger])
    ->search()
    ->opens('order'),
```

```json for=table-wide
{"width": 700, "height": 360, "api": {"api/orders": [{"id": 1, "customer": "Sita Sharma", "total": 12500, "at": "2026-12-20", "status": "sent"}, {"id": 2, "customer": "Ram Thapa", "total": 840, "at": "2026-12-21", "status": "new"}, {"id": 3, "customer": "Mina Rai", "total": 3200, "at": "2026-12-22", "status": "late"}]}}
```

The headings and the first column stay in sight. On a phone too narrow for the columns, the same table shows each row as a card:

```php picture=table-narrow
Ui::table('api/orders')
    ->col('customer')->sortable()
    ->col('total')->number()->sortable()
    ->col('town')
    ->col('at', 'Day')->date()
    ->col('paid_by', 'Paid by')
    ->col('status')->badge(['sent' => Tone::Success, 'late' => Tone::Danger]),
```

```json for=table-narrow
{"height": 520, "api": {"api/orders": [{"id": 1, "customer": "Sita Sharma", "total": 12500, "town": "Pokhara", "paid_by": "Card", "at": "2026-12-20", "status": "sent"}, {"id": 2, "customer": "Ram Thapa", "total": 840, "town": "Kathmandu", "paid_by": "Cash", "at": "2026-12-21", "status": "new"}]}}
```

Your API gets `sort=total`, or `sort=-total` for the highest first, and `search`. **Sort only by fields you know**, as anybody can send another.

| | |
|---|---|
| `->number()` `->date()` `->format('money')` | How a column is written |
| `->badge([...])` | A status in colours |
| `->cell(Ui::icon('edit'))` | Any piece in a column |
| `->selectable('picked')` | Rows can be chosen, and their ids are in `state.picked` |
