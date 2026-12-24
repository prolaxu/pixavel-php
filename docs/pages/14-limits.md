# Limits

- **A new kind of widget or phone feature** needs a new version of the app. After that, every page can use it.
- **Logic** belongs in your API. Pages have conditions, sums and simple steps.
- **The first visit to a page** needs internet. After that it opens offline too, but its data and its forms need a connection.
- **Hiding a page is not security.** Check permissions in your API.
- **Games and heavy animation** are better written in Flutter. They can stand in a page as a piece of your own.

## Long pages

| For | Use |
|---|---|
| More than some tens of rows | `Ui::list()` or `Ui::table()`, and not `each()` |
| Hundreds of fields | `Ui::steps()`, as each step is built when it is opened |

## Without Laravel

The core is plain PHP:

```php
$pixavel = (new Pixavel)->register(OffersPage::class);
$reply = $pixavel->handle('pages/offers', $_SERVER['HTTP_IF_NONE_MATCH'] ?? null, $user);
// $reply->status, $reply->headers, $reply->body
```

Live updates, languages and the commands are Laravel's. `$pixavel->translate(...)` and `$pixavel->live(...)` let you bring your own.
