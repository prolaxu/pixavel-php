# Home pages and charts

## Slides

```php picture=home-carousel
Ui::carousel([
    Ui::cover('/1.jpg', [Ui::title('Dashain sale'), Ui::text('20 % off all tea')]),
    Ui::cover('/2.jpg', [Ui::title('New: clay cups')]),
], every: 5),
Ui::scroll([
    Ui::card([Ui::image('/3.jpg', height: 80), Ui::text('Ilam tea')]),
    Ui::card([Ui::image('/4.jpg', height: 80), Ui::text('Honey')]),
    Ui::card([Ui::image('/5.jpg', height: 80), Ui::text('Tea pot')]),
], itemWidth: 150),
```

They turn by themselves until somebody touches them. For slides from your API: `Ui::carousel('data.offers', Ui::cover('{{item.image}}', [...]))`.

## Charts

Four kinds, for lists in state or from `$load`. Touching one tells its numbers.

```php picture=chart-line
Ui::chart('line', 'data.months', 'month', ['sales' => 'Sales', 'costs' => 'Costs']),
```

```json for=chart-line
{"data": {"months": [{"month": "Jul", "sales": 40, "costs": 31}, {"month": "Aug", "sales": 52, "costs": 33}, {"month": "Sep", "sales": 48, "costs": 36}, {"month": "Oct", "sales": 71, "costs": 40}, {"month": "Nov", "sales": 66, "costs": 38}]}}
```

```php picture=chart-column
Ui::chart('column', 'data.months', 'month', ['sales' => 'Sales']),
```

```json for=chart-column
{"data": {"months": [{"month": "Jul", "sales": 40}, {"month": "Aug", "sales": 52}, {"month": "Sep", "sales": 48}, {"month": "Oct", "sales": 71}, {"month": "Nov", "sales": 66}]}}
```

```php picture=chart-bar
Ui::chart('bar', 'data.products', 'name', ['sold' => 'Sold']),
```

```json for=chart-bar
{"data": {"products": [{"name": "Ilam tea", "sold": 128}, {"name": "Clay cup", "sold": 84}, {"name": "Honey", "sold": 39}]}}
```

```php picture=chart-donut
Ui::chart('donut', 'data.kinds', 'name', ['orders' => 'Orders']),
```

```json for=chart-donut
{"data": {"kinds": [{"name": "Shop", "orders": 60}, {"name": "App", "orders": 28}, {"name": "Phone", "orders": 12}]}}
```

| Kind | For |
|---|---|
| `line` | A course over time |
| `column` | Amounts over time |
| `bar` | Names that are words |
| `donut` | The parts of a whole |
