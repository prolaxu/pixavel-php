# Photos, maps and more

These need a phone's camera or a library of their own, so each is a small Flutter package. Add only what you use.

| Piece | Package |
|---|---|
| `Ui::photo()` | `pixavel_camera` |
| `->scan('sku')` | `pixavel_scanner` |
| `Ui::map()` `Ui::place()` | `pixavel_maps` |
| `Ui::video()` | `pixavel_video` |
| Push notifications | `pixavel_push` |
| `Ui::signature()` | In `pixavel_kit` already |

```sh
flutter pub add pixavel_camera pixavel_scanner
```

```dart
void main() => runPixavel(
  'https://shop.example.com',
  plugins: const [PixavelCamera(), PixavelScanner()],
);
```

This is part of the app, so it needs a new version in the store. After that, use the pieces on any page.

## Photos

```php picture=addon-photo
Ui::photo('receipt')->required(),
```

Taken here and now, or chosen, made smaller, and sent to your API. `multiple: true` allows many. An app without the package shows a file field in its place.

If `flutter build apk --release` stops with "Unexpected failure during lint analysis of ExifDataCopier.java", that is Android's own lint crashing on the plugin that takes the photos. In `android/app/build.gradle.kts`, add inside `android { }`:

```kotlin
lint { checkReleaseBuilds = false }
```

## Signatures

```php picture=addon-signature tap=Add
Ui::signature('signature', 'Sign here')->required(),
```

```json for=addon-signature
{"height": 460}
```

It arrives at your API as a PNG, black on white.

## Barcodes

```php picture=addon-scan
Ui::row([
    Ui::field('sku', 'Code')->grow(),
    Ui::button('Scan', 'tonal')->scan('sku'),
]),
```

## Maps

```php picture=addon-map
Ui::map('data.shops')->opens('shop', ['id' => '{{event.id}}']),
```

```json for=addon-map
{"data": {"shops": [{"id": 1, "name": "Thamel", "lat": 27.7154, "lng": 85.3123}, {"id": 2, "name": "Patan", "lat": 27.6727, "lng": 85.3253}, {"id": 3, "name": "Bhaktapur", "lat": 27.671, "lng": 85.4298}]}}
```

Each place has `lat` and `lng`. `Ui::place('address', near: [27.7, 85.3])` lets somebody choose one.

The pictures come from OpenStreetMap, whose servers are for small apps. For a busy one, name a provider of your own: `PixavelMaps(appId: …, tiles: …, credit: …)`.

## Videos

```php
Ui::video('{{data.video_url}}')
```

Plays `.mp4` and `.m3u8` once somebody taps it.

## Push notifications

You need a Firebase project of your own. Run `flutterfire configure`, and then:

```dart
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp(options: DefaultFirebaseOptions.currentPlatform);
  final kit = await PixavelKit.open('https://shop.example.com');
  unawaited(PixavelPush(kit).start());
  runApp(kit.app());
}
```

Once somebody has signed in and allowed it, the app sends `POST api/devices` with `token` and `platform`. Keep it with the user, and send with any Firebase library. `data` says which page a tap opens:

```json
{
  "notification": {"title": "Your order is on its way"},
  "data": {"page": "order", "params": "{\"id\": 7}"}
}
```

## Something else

Any Flutter widget can be a piece. See [Your own pieces](flutter.html).
