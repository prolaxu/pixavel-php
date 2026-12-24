# Actions

Write what happens on the piece itself, in order.

```php picture=action-ask tap=Delete
Ui::button('Delete')
    ->ask('Delete this offer?', 'You cannot undo this.', yes: 'Delete', danger: true)
    ->delete('api/offers/7')
    ->success('Deleted')
    ->back(),
```

```json for=action-ask
{"height": 420}
```

If the person says no, nothing after `ask()` happens. If the request fails, nothing after it happens either.

| Action | What it does |
|---|---|
| `->post(url, [...])` `->put()` `->delete()` | Asks your API. The answer is `{{event}}` for what follows |
| `->submit(url)` | Checks the fields and sends them all |
| `->ask(title, message)` | Asks first |
| `->success('Saved')` | Shows a short message |
| `->opens('order', ['id' => 7])` | Opens a page |
| `->back()` | Goes back |
| `->refresh()` | Loads the page's data and lists again |
| `->sheet([...])` `->dialog([...])` | Opens a popup |
| `->set()` `->toggle()` `->append()` `->remove()` `->move()` | Change [state](state.html) |
| `->signIn()` `->signOut()` | See [A whole app](app.html) |
| `->scan('sku')` | Reads a barcode. See [Photos, maps and more](addons.html) |
| `->native('open', ['url' => 'tel:…'])` | Something only the app can do |

They run on a tap. On a toggle, choice or date they run when it changes, with the new value as `{{event}}`:

```php picture=action-change
Ui::toggle('sms', 'Send me SMS')->put('api/settings', ['sms' => '{{event}}']),
Ui::tile('Dashain sale', '20 % off')->opens('offer', ['id' => 7]),
```

A button shows that it is busy and ignores a second tap.

## A popup

```php picture=action-sheet tap=Filter
Ui::button('Filter')->sheet([
    Ui::heading('Filter'),
    Ui::chips('kind', ['all' => 'All', 'open' => 'Open', 'paid' => 'Paid'])->default('all'),
    Ui::button('Done')->back(),
]),
```

```json for=action-sheet
{"height": 460}
```

## The long way

For steps that differ when a request fails, use `onTap()` with `Action`:

```php
Ui::button('Save', loading: Expr::path('state.saving'))->onTap(
    Action::post('api/offers', ['form' => '{{state.form}}'])
        ->validate()
        ->loading('state.saving')
        ->then(Action::toast('Saved'), Action::back())
        ->catch(Action::set('state.failed', true)),
);
```

Requests go only to your own server, because they carry the person's token.
