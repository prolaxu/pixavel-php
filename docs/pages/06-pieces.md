# Pieces

What a page is made of, besides [fields](forms.html), [lists and tables](lists.html) and [charts](home.html).

## Text

```php picture=piece-text
Ui::heading('A heading'),
Ui::title('A title'),
Ui::text('Ordinary text'),
Ui::text('Small and quiet', TextStyle::Caption, Tone::Muted),
Ui::text('Something is wrong', tone: Tone::Danger),
```

## Badges, icons and pictures

```php picture=piece-badge
Ui::wrap([
    Ui::badge('Paid', Tone::Success), Ui::badge('Waiting', Tone::Warning),
    Ui::badge('Late', Tone::Danger), Ui::badge('Draft', Tone::Muted),
]),
Ui::row([Ui::icon('star', Tone::Warning), Ui::icon('cart'), Ui::icon('location'), Ui::avatar('Sita Sharma')]),
Ui::image('/tea.jpg', height: 140, rounded: true),
```

Give the tones of a status in one place: `->tones(['paid' => Tone::Success, 'late' => Tone::Danger])`.

## Buttons

```php picture=piece-button
Ui::button('Filled')->opens('order'),
Ui::button('Tonal', 'tonal')->opens('order'),
Ui::button('Outlined', 'outlined', icon: 'edit')->opens('order'),
Ui::button('Text', 'text')->opens('order'),
Ui::button('Delete', tone: Tone::Danger, icon: 'delete')->delete('api/orders/7'),
Ui::button('Not now')->disabled(),
```

A button that does nothing is off as well.

## Rows of a list

```php picture=piece-tile
Ui::tile('Sita Sharma', 'Pokhara', leading: Ui::avatar('Sita Sharma'), trailing: Ui::badge('New', Tone::Info)),
Ui::divider(),
Ui::tile('Settings', leading: Ui::icon('settings'), trailing: Ui::icon('more')),
```

## Cards and layout

```php picture=piece-card
Ui::card([
    Ui::row([Ui::heading('This month')->grow(), Ui::badge('+12 %', Tone::Success)]),
    Ui::text('Rs 84,200', TextStyle::Title),
    Ui::progress(70, Tone::Success),
]),
Ui::row([
    Ui::card([Ui::text('Orders'), Ui::title('128')])->grow(),
    Ui::card([Ui::text('Returns'), Ui::title('3')])->grow(),
]),
```

| Piece | |
|---|---|
| `column([...])` `row([...])` | Below or beside each other. `->grow()` takes the room that is left |
| `wrap([...])` | Beside each other, and on the next line when it is full |
| `scroll([...])` | Beside each other and on past the edge |
| `card([...])` `divider()` `spacer()` | |
| `loader()` `empty('Nothing yet')` | While waiting, and when there is nothing |

## Tabs

```php picture=piece-tabs
Ui::tabs([
    'Details' => Ui::column([Ui::text('Picked in spring.'), Ui::text('200 g')], pad: Space::Md),
    'Reviews' => Ui::column([Ui::text('Nobody has written one yet.')], pad: Space::Md),
]),
```

A part is built when it is first opened.

## Any piece

| | |
|---|---|
| `->when(Expr)` `->showIf('open')` | Shown only then |
| `->grow()` | Takes the room that is left in a row |
| `->fallback(...)` | What an older app shows instead |
| `->onTap(...)` | See [Actions](actions.html) |

A part you use often is a PHP function that returns a piece.
