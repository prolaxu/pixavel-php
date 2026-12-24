# Start

You write a page in PHP. The server sends it as JSON, and the app draws it with real Flutter widgets. Change the PHP, and the app shows the new page without a new version in the store.

> **This guide is for version 0.3, which is not released yet.** With 0.2 there is no preview, no live updates, no languages, and none of the pieces under [Photos, maps and more](addons.html).

## 1. Install

In a Laravel project:

```sh
composer require prolaxu/pixavel
php artisan vendor:publish --tag=pixavel-config
php artisan make:pixavel-page OfferForm
```

## 2. Write the page

```php picture=start-offer
class OfferFormPage extends Page
{
    public string $title = 'New offer';

    public function body(): array
    {
        return [
            Ui::field('name')->required()->max(60),
            Ui::number('amount')->required()->min(1),
            Ui::toggle('notify', 'Tell customers'),
            Ui::textarea('message')->showIf('notify'),
            Ui::submit('Save', 'api/offers')->success('Saved')->back(),
        ];
    }
}
```

Name it under `pages` in `config/pixavel.php`:

```php
'pages' => [App\Pixavel\OfferFormPage::class],
```

`api/offers` is an ordinary route of yours. It checks what it gets, as always, and a validation error shows under its field.

## 3. See it on your phone

Install [Pixavel Preview](https://github.com/prolaxu/pixavel-preview/releases/latest) on an Android phone in the same Wi-Fi, and run:

```sh
php artisan pixavel:preview
```

Type the address it shows into the app. From now on, the phone shows a page a second after you save it.

## 4. Put it into an app

A new app is one line of Dart:

```sh
flutter create shop && cd shop
flutter pub add pixavel_kit
```

```dart
import 'package:pixavel_kit/pixavel_kit.dart';

void main() => runPixavel('https://shop.example.com');
```

To show one page in an app you have already, see [Flutter](flutter.html).

## Versions

| | Needs |
|---|---|
| `prolaxu/pixavel` | PHP 8.2, and Laravel 11, 12 or 13 if you use Laravel |
| `pixavel` | Flutter 3.35 |
| `pixavel_kit` | Flutter 3.41 |
