# Flutter

## A new app

`pixavel_kit` brings requests, a safe for the token, storage, uploads and links:

```dart
void main() => runPixavel('https://shop.example.com');
```

## One page of an app you have

```sh
flutter pub add pixavel_kit
```

Open the kit once, when your app starts:

```dart
late final PixavelKit kit;

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  kit = await PixavelKit.open('https://shop.example.com');
  runApp(const MyApp());
}
```

Then show the page you want, anywhere:

```dart
Navigator.of(context).push(MaterialPageRoute(builder: (_) => kit.page('offers')));

kit.page('offer', params: {'id': 7})     // with params
kit.view('offers')                       // only its body, in a screen of your own
```

Only that page is loaded, and only when it is opened. Nothing else in your app changes.

If your app signs people in by itself, pass their token on, and end it when they leave:

```dart
await kit.session.signIn(token, user: '${user.id}');
await kit.session.signOut();
```

## With your own requests

`pixavel` alone has no dependencies. Tell it how your app sends a request:

```dart
class MyHost extends PixavelHost {
  @override
  Future<UiResponse> request(String method, String path, {Map<String, dynamic>? query, Object? body}) async {
    try {
      final r = await dio.request(path, queryParameters: query, data: body,
          options: Options(method: method, validateStatus: (_) => true));
      return UiResponse(r.statusCode ?? 0, r.data);
    } on DioException {
      return const UiResponse(0);   // no connection
    }
  }
}
```

Put a `Pixavel` around one page, or above your navigator for all of them:

```dart
final client = PixavelClient(MyHost(), cache: MyCache(), user: '${user.id}');

Pixavel(client: client, child: const PixavelPage('offers'))
```

Always set `user`. Pages differ by permission, so everything is stored under it. Make a new client when somebody else signs in.

## Your own pieces

Write the widget once in Flutter:

```dart
class ShopPlugin extends PixavelPlugin {
  const ShopPlugin();

  @override
  Map<String, UiBuilder> get components => {
    'price': (b) => PriceTag(amount: b.number('amount') ?? 0, onTap: b.on('tap')),
  };
}

void main() => runPixavel('https://shop.example.com', plugins: const [ShopPlugin()]);
```

Give it a name in PHP, in a service provider:

```php
Ui::macro('price', fn (string $amount) => Ui::piece('price', ['amount' => $amount]));
```

And use it on any page:

```php
Ui::price('{{item.price}}')->opens('offer', ['id' => '{{item.id}}'])
```

A plugin can also have `actions`, `operations`, `rules`, `formats` and `icons`. A name Pixavel has already replaces its own, and `b.builtIn()` still gives you the original. Wrap a control of your own in `UiControl`, and it has a label, rules and server errors.

## How the app looks

| In your host | For |
|---|---|
| `theme` | Colours, text styles, spacing and the colours of charts |
| `buildPage` `buildLoading` `buildMessage` | The frame around a page, waiting, and errors |
| `format` | How amounts and dates are written |
| `navigate` `back` `toast` | Your own router and messages |

With the kit, extend `KitHost` and give it to `PixavelKit.open(server, host: …)`.
