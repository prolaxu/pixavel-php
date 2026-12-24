# Changelog

## 0.3.0 (not released yet)

- `php artisan pixavel:preview` shows your pages on a phone while you write them.
- `$listen` and `Pixavel::changed('orders')`: open pages load again at once, over Laravel Reverb or Pusher.
- Pages in many languages: Laravel's `lang/*.json`, `php artisan pixavel:texts ne` and `Action::language('ne')`.
- `Ui::photo()`, `Ui::signature()`, `Ui::map()`, `Ui::place()`, `Ui::video()` and `->scan('sku')`.

The new pieces and live updates need version 0.2 of the Flutter packages. Everything else works with 0.1.

## 0.2.0

A shorter way to write pages. Pages for 0.1.0 work as before and give the same JSON, so the app needs no
new version.

- Properties for what a page is: `$title`, `$permission`, `$guest`, and `$load` and `$fill` for its data.
  The class names the page.
- `Ui::field('name')->required()`: one word brings its own state and label, and `Ui::submit()` sends it.
- `Ui::button('Delete')->ask(...)->delete(...)->success(...)->back()`: actions on the piece itself.
- `Ui::table('api/orders')->col('total')->number()->sortable()->search()->opens('order')`.
- `->set('step', 2)`, `->toggle('open')`, `->append(...)`, `->remove(...)` and `->move(...)` change state.
- `body()` may give a list, and `Action::signIn()` knows what most servers call a token.

A macro of your own that has the name of a new method, such as `Ui::macro('title', ...)`, now fails with
a message. Give it another name.

## 0.1.0

First version of Pixavel. It replaces the earlier FlutterPHP and flutter-kit code and is not
compatible with it.

With tables, slides, charts, uploads, and signing in with tokens that are renewed.
