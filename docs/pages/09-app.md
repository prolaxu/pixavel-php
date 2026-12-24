# A whole app

In a service provider:

```php
Pixavel::app(App::make('Tea Store', home: 'home')
    ->tab('home', 'Home', 'home')
    ->tab('orders', 'Orders', 'list')
    ->tab('account', 'Account', 'user')
    ->theme('#0F766E')
    ->login('login'));
```

The Flutter side stays one line: `runPixavel('https://shop.example.com')`. A tab is shown only to people who may open its page.

## Signing in

```php picture=app-login
class LoginPage extends Page
{
    public string $title = 'Tea Store';
    public bool $guest = true;

    public function body(): array
    {
        return [
            Ui::title('Welcome back'),
            Ui::email()->required(),
            Ui::password()->required(),
            Ui::submit('Sign in', 'api/login')->signIn(['me' => '{{event.user}}']),
        ];
    }
}
```

Your API answers with `token` and `user`, for example with Sanctum:

```php
Route::post('login', function (Request $request) {
    $request->validate(['email' => 'required|email', 'password' => 'required']);
    $user = User::firstWhere('email', $request->email);
    if (! $user || ! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages(['email' => 'That is not right.']);
    }

    return ['token' => $user->createToken('app')->plainTextToken, 'user' => $user->only('id', 'name')];
})->middleware('throttle:5,1');
```

Guests have to reach the login page, so in `config/pixavel.php` leave `middleware` at `['api']` and set `guard` to `'sanctum'`. A guest gets the pages with `$guest`, and no others.

The app keeps the token in the phone's own safe and sends it with every request. When your API answers 401, the person signs in again.

Signing out: `Ui::button('Sign out')->post('api/logout')->signOut()`.

## Tokens that are renewed

A token that lives for minutes is safer than one that lives for months:

```php
Ui::submit('Sign in', 'api/login')->signIn(['me' => '{{event.user}}'], refreshUrl: 'api/refresh')
```

The login answers with `refresh_token` as well. When the token has run out, the app posts it to that address and carries on with the new one, without the person noticing. A 401 from there ends the session.

## Files

`Ui::file()` and `Ui::photo()` send the file as `file` to `api/files`, or to their `to:`. Answer with `{"data": {"id": 7}}`. Check its type and size.

## Before you release

- Use https. The token goes with every request.
- **Android:** add the `INTERNET` permission to `AndroidManifest.xml`. Flutter adds it only while you develop.
- **iPhone:** say in `Info.plist` why you need the photos or the camera.
- Check permissions in your API, for every request.
- Limit how often somebody may try to sign in.
