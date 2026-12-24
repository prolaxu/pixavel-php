# Languages

Write your pages in one language. The others are Laravel's own language files.

**1.** Name them in `config/pixavel.php`, the one you write in first:

```php
'languages' => ['en', 'ne'],
```

**2.** Collect the texts of all your pages:

```sh
php artisan pixavel:texts ne
```

**3.** Translate them in `lang/ne.json`. Run the command again after you change a page: it adds the new texts and leaves yours as they are.

```json
{
    "New offer": "नयाँ अफर",
    "Save": "सेभ गर्नुहोस्",
    "Hello {{shared.me.name}}": "नमस्ते {{shared.me.name}}"
}
```

The app takes the phone's language if you have it, and else the first. Its own words, such as "Try again" and "This is needed", are in that file as well.

## Let people choose

```php
Ui::select('language', ['en' => 'English', 'ne' => 'नेपाली'])->then(Action::language('{{event}}'))
```

The choice is kept after a restart.

## Your API

Put the middleware on your own routes, and validation errors come in the same language:

```php
Route::middleware(['api', 'pixavel.language'])->group(...);
```

What people wrote themselves, such as the name of a product, comes from your API and is shown as it is.
