<?php

namespace Pixavel;

use Pixavel\Concerns\Macroable;
use Pixavel\Enums\Space;
use Pixavel\Enums\TextStyle;
use Pixavel\Enums\Tone;
use Pixavel\Exceptions\PixavelException;

/** The pieces a page is made of. Each one is a type in ../spec/page.schema.json. */
class Ui
{
    use Macroable;

    /** @var list<string> Rules the app knows besides its own. */
    private static array $rules = [];

    /**
     * A piece of your own, drawn by the component of that name in the app. Give it a name
     * and arguments worth reading with `Ui::macro()`.
     *
     * @param  array<string, mixed>  $props
     * @param  list<Node>  $children
     */
    public static function piece(string $type, array $props = [], array $children = [], ?string $model = null): Node
    {
        return new Node($type, $props, $children, $model);
    }

    /** Says that the app has a rule of this name, so that a field may use it. */
    public static function rule(string $name): void
    {
        self::$rules[] = $name;
    }

    /* Layout */

    /** @param list<Node> $children */
    public static function column(array $children, Space|int $gap = Space::Sm, Space|int|null $pad = null, ?string $align = null): Node
    {
        return new Node('column', compact('gap', 'pad', 'align'), $children);
    }

    /**
     * Fields, tiles, cards and columns in a row share its width; the rest is as wide as it needs.
     *
     * @param  list<Node>  $children
     */
    public static function row(array $children, Space|int $gap = Space::Sm, Space|int|null $pad = null, ?string $align = null): Node
    {
        return new Node('row', compact('gap', 'pad', 'align'), $children);
    }

    /**
     * Side by side, on to the next line when there is no room.
     *
     * @param  list<Node>  $children
     */
    public static function wrap(array $children, Space|int $gap = Space::Sm): Node
    {
        return new Node('wrap', compact('gap'), $children);
    }

    /** @param list<Node> $children */
    public static function card(array $children, Space|int $gap = Space::Xs, Space|int $pad = Space::Md): Node
    {
        return new Node('card', compact('gap', 'pad'), $children);
    }

    /**
     * Side by side and on past the edge of the screen. The entries of an each() in it count
     * one by one. `$itemWidth` makes them all as wide, as on a board.
     *
     * @param  list<Node>  $children
     */
    public static function scroll(array $children, Space|int $gap = Space::Sm, ?int $itemWidth = null): Node
    {
        return new Node('scroll', compact('gap', 'itemWidth'), $children);
    }

    /**
     * Parts of a page behind tabs. Each may be a list, if the tabs themselves are where a
     * list may be. A part is built when it is first opened, or when a form with fields in
     * it is checked. A tab with a `when()` that does not hold is left out.
     *
     * @param  array<string, Node>  $tabs  label => what is behind it
     */
    public static function tabs(array $tabs): Node
    {
        return new Node('tabs', ['labels' => array_map(strval(...), array_keys($tabs))], array_values($tabs));
    }

    /**
     * A form in steps. "Next" checks the step it is on; the last button checks them all and
     * then runs `onSubmit()`. A mistake the server finds opens the step it is in. A step
     * with a `when()` that does not hold is left out.
     *
     *   Ui::steps(['Who' => ..., 'What' => ...], 'state.step', done: 'Send')->onSubmit(...)
     *
     * @param  array<string, Node>  $steps  label => what is in it
     * @param  string|null  $model  Keeps the step it is on, from 1, when the page wants to know or change it.
     */
    public static function steps(array $steps, ?string $model = null, ?string $done = null, ?string $next = null, ?string $previous = null, ?Expr $loading = null): Node
    {
        return new Node('steps', ['labels' => array_map(strval(...), array_keys($steps)), 'done' => $done, 'next' => $next, 'previous' => $previous, 'loading' => $loading], array_values($steps), $model);
    }

    public static function divider(): Node
    {
        return new Node('divider');
    }

    public static function spacer(Space|int $size = Space::Md): Node
    {
        return new Node('spacer', compact('size'));
    }

    /**
     * Pieces below each other with the usual room around them, which is what a page or popup
     * gives a plain list of pieces. One that fills the page, as a list does, stays as it is.
     *
     * @internal
     *
     * @param  list<Node>  $children
     */
    public static function stack(array $children): Node
    {
        return count($children) === 1 && $children[0]->fillsPage() ? $children[0] : self::column($children, Space::Md, pad: Space::Md);
    }

    /* Content */

    public static function title(string|Expr $text): Node
    {
        return self::text($text, TextStyle::Title);
    }

    public static function heading(string|Expr $text): Node
    {
        return self::text($text, TextStyle::Heading);
    }

    public static function text(string|Expr $text, TextStyle|string $style = TextStyle::Body, Tone|Expr|string|null $tone = null, ?int $maxLines = null, ?string $align = null): Node
    {
        return new Node('text', compact('text', 'style', 'tone', 'maxLines', 'align'));
    }

    public static function icon(string|Expr $name, Tone|Expr|string|null $tone = null, ?int $size = null): Node
    {
        return new Node('icon', compact('name', 'tone', 'size'));
    }

    /** @param string|Expr|null $label What it shows, for people who use a screen reader. */
    public static function image(string|Expr $url, ?int $height = null, ?int $width = null, ?string $fit = null, bool $rounded = false, string|Expr|null $label = null): Node
    {
        return new Node('image', ['url' => $url, 'height' => $height, 'width' => $width, 'fit' => $fit, 'rounded' => $rounded ?: null, 'label' => $label]);
    }

    /** A picture, or the first letters of the name without one. */
    public static function avatar(string|Expr $name, string|Expr|null $url = null, int $size = 40): Node
    {
        return new Node('avatar', compact('name', 'url', 'size'));
    }

    public static function badge(string|Expr $text, Tone|Expr|string|null $tone = null): Node
    {
        return new Node('badge', compact('text', 'tone'));
    }

    /** The common list row: something in front, a title, a line below, something behind. */
    public static function tile(string|Expr $title, string|Expr|null $subtitle = null, ?Node $leading = null, ?Node $trailing = null): Node
    {
        return (new Node('tile', compact('title', 'subtitle')))->slot('leading', $leading)->slot('trailing', $trailing);
    }

    public static function empty(string|Expr $title, string|Expr|null $message = null, ?string $icon = null, ?Node $action = null): Node
    {
        return (new Node('empty', compact('title', 'message', 'icon')))->slot('action', $action);
    }

    /** From 0 to 100, or null while nobody knows. */
    public static function progress(int|float|Expr|string|null $percent, Tone|Expr|string|null $tone = null): Node
    {
        return new Node('progress', compact('percent', 'tone'));
    }

    public static function loader(): Node
    {
        return new Node('loader');
    }

    /* Controls */

    /** @param string|Expr $kind filled, tonal, outlined or text */
    public static function button(string|Expr $label, string|Expr $kind = 'filled', ?string $icon = null, Tone|Expr|string|null $tone = null, ?Expr $loading = null, ?Expr $disabled = null): Node
    {
        return new Node('button', compact('label', 'kind', 'icon', 'tone', 'loading', 'disabled'));
    }

    /**
     * A button that checks the fields around it, sends them and shows that it is busy. What
     * follows happens when that has worked:
     *
     *   Ui::submit('Save', 'api/offers')->success('Saved')->back()
     *
     * It sends every field that is named with one word, also one that is hidden.
     *
     * @param  string  $method  POST or PUT
     * @param  array<string, mixed>  $with  Sent along: `['shop' => '{{params.shop}}']`.
     */
    public static function submit(string|Expr $label, string $url, string $method = 'POST', array $with = [], string|Expr $kind = 'filled', ?string $icon = null): Node
    {
        return self::button($label, $kind, $icon)->submit($url, $method, $with);
    }

    /*
     * One word is enough of a name: `Ui::field('name')` keeps `state.name`, is called "Name",
     * and is sent by submit(). With a path, `state.form.name`, you declare the state yourself.
     *
     * What all of these share, set with a method: `->required()`, `->min(3)`, `->max(60)`,
     * `->default(...)`, `->helper('...')`, `->disabled(...)`, `->clearable()`,
     * `->messages([...])`, `->showIf('...')` and `->onChange(...)`.
     *
     * Rules: required, accepted, email, url, number, integer, digits:4, min:3, max:50,
     * same:{{state.form.password}}, after:{{state.form.from}}, before:2027-01-01, or one of
     * the app's from rule(). An Expr can decide whether there is a rule at all:
     * `Expr::path('state.form.company')->then('required')`.
     */

    /**
     * @param  string  $keyboard  text, number, email, phone, url or multiline
     * @param  list<string|Expr>  $rules
     * @param  string|null  $prefix  Stands in the field before what is typed, and `$suffix` after it.
     * @param  int|null  $limit  Counts the characters, and stops at this many.
     * @param  string|null  $autofill  name, email, phone, username, password, new-password, code or address
     */
    public static function field(string $model, ?string $label = null, ?string $hint = null, string $keyboard = 'text', array $rules = [], ?string $icon = null, bool $secret = false, string|Expr|null $prefix = null, string|Expr|null $suffix = null, ?int $limit = null, ?string $autofill = null): Node
    {
        return new Node('field', [
            'label' => $hint === null ? self::label($model, $label) : $label, 'hint' => $hint, 'keyboard' => $keyboard, 'rules' => self::rules($rules), 'icon' => $icon, 'secret' => $secret ?: null,
            'prefix' => $prefix, 'suffix' => $suffix, 'limit' => $limit, 'autofill' => $autofill,
        ], model: $model);
    }

    public static function email(string $model = 'email', ?string $label = null): Node
    {
        return self::field($model, $label, keyboard: 'email', rules: ['email'], autofill: 'email');
    }

    /** @param bool $isNew For choosing one, so that the phone offers to make it up. */
    public static function password(string $model = 'password', ?string $label = null, bool $isNew = false): Node
    {
        return self::field($model, $label, secret: true, autofill: $isNew ? 'new-password' : 'password');
    }

    public static function phone(string $model = 'phone', ?string $label = null): Node
    {
        return self::field($model, $label, keyboard: 'phone', autofill: 'phone');
    }

    public static function number(string $model, ?string $label = null): Node
    {
        return self::field($model, $label, keyboard: 'number', rules: ['number']);
    }

    /** Text of several lines. */
    public static function textarea(string $model, ?string $label = null): Node
    {
        return self::field($model, $label, keyboard: 'multiline');
    }

    /**
     * @param  array<string|int, string>|Expr  $options  value => label, or state holding [{value, label}]
     * @param  list<string|Expr>  $rules  With $multiple, min:2 and max:5 count the choices.
     * @param  bool  $multiple  Any number of them; state then holds a list.
     */
    public static function select(string $model, array|Expr $options, ?string $label = null, array $rules = [], bool $multiple = false): Node
    {
        return new Node('select', ['multiple' => $multiple ?: null, 'options' => self::options($options), 'label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    /**
     * Chooses from records the server searches: it gets `search`, and pages as for list().
     * State then holds the whole record, so send `{{state.form.customer.id}}`.
     *
     *   Ui::lookup('state.form.customer', 'api/customers', 'Customer', title: 'name', subtitle: 'town')
     *
     * @param  list<string|Expr>  $rules
     * @param  array<string, mixed>  $query  Sent along with every search.
     * @param  string  $key  The field that tells two records apart.
     */
    public static function lookup(string $model, string $url, ?string $label = null, array $rules = [], string $title = 'name', ?string $subtitle = null, array $query = [], bool $multiple = false, string $key = 'id'): Node
    {
        return new Node('lookup', [
            'url' => Action::endpoint($url), 'label' => self::label($model, $label), 'rules' => self::rules($rules), 'title' => $title, 'subtitle' => $subtitle,
            'query' => $query, 'multiple' => $multiple ?: null, 'key' => $key === 'id' ? null : $key,
        ], model: $model);
    }

    /**
     * Keeps `2026-12-24`, and shows it the way the app shows dates.
     *
     * @param  list<string|Expr>  $rules
     * @param  string|Expr|null  $min  The first day that can be picked, as `2026-01-01`; `$max` is the last.
     */
    public static function date(string $model, ?string $label = null, array $rules = [], string|Expr|null $min = null, string|Expr|null $max = null): Node
    {
        return new Node('date', ['label' => self::label($model, $label), 'rules' => self::rules($rules), 'min' => $min, 'max' => $max], model: $model);
    }

    /**
     * Keeps `09:05`, on a 24 hour clock.
     *
     * @param  list<string|Expr>  $rules
     */
    public static function time(string $model, ?string $label = null, array $rules = []): Node
    {
        return new Node('time', ['label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    /** @param list<string|Expr> $rules */
    public static function toggle(string $model, string|Expr|null $label = null, array $rules = []): Node
    {
        return new Node('toggle', ['label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    /** @param list<string|Expr> $rules `accepted` insists on it, as for terms. */
    public static function check(string $model, string|Expr|null $label = null, array $rules = []): Node
    {
        return new Node('check', ['label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    /**
     * One choice from a few, all visible, or any number of them.
     *
     * @param  array<string|int, string>|Expr  $options  value => label, or state holding [{value, label}]
     * @param  list<string|Expr>  $rules
     */
    public static function chips(string $model, array|Expr $options, bool $multiple = false, ?string $label = null, array $rules = []): Node
    {
        return new Node('chips', ['multiple' => $multiple ?: null, 'options' => self::options($options), 'label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    /**
     * One of a few, each with a line of its own.
     *
     * @param  array<string|int, string>|Expr  $options  value => label, or state holding [{value, label}]
     * @param  list<string|Expr>  $rules
     */
    public static function radio(string $model, array|Expr $options, ?string $label = null, array $rules = []): Node
    {
        return new Node('radio', ['options' => self::options($options), 'label' => self::label($model, $label), 'rules' => self::rules($rules)], model: $model);
    }

    public static function slider(string $model, ?string $label = null, int|float $min = 0, int|float $max = 100, int|float $step = 1, ?string $suffix = null): Node
    {
        $label = self::label($model, $label);

        return new Node('slider', compact('label', 'min', 'max', 'step', 'suffix'), model: $model);
    }

    /** How many, with a button on both sides. */
    public static function counter(string $model, ?string $label = null, int|float|Expr|null $min = 0, int|float|Expr|null $max = null, int|float $step = 1): Node
    {
        $label = self::label($model, $label);

        return new Node('counter', compact('label', 'min', 'max', 'step'), model: $model);
    }

    /**
     * The app picks and uploads the file in its native action `pick_file`, and state keeps
     * what that returns: `{name, ...}`, or a list of them.
     *
     * @param  list<string|Expr>  $rules
     * @param  list<string>  $accept  Such as `image` or `pdf`, for the app to read.
     * @param  string|null  $to  The endpoint to send it to, when it is not the app's usual one.
     */
    public static function file(string $model, ?string $label = null, array $rules = [], bool $multiple = false, array $accept = [], ?string $to = null): Node
    {
        return new Node('file', ['label' => self::label($model, $label), 'rules' => self::rules($rules), 'multiple' => $multiple ?: null, 'accept' => $accept, 'to' => $to === null ? null : Action::endpoint($to)], model: $model);
    }

    /* Repeating */

    /* Pieces from packages the app adds: pixavel_camera, pixavel_maps and pixavel_video */

    /**
     * A photo, taken here and now or chosen, and sent to your API like a file(). An app
     * without `pixavel_camera` shows a file() in its place.
     *
     * @param  list<string|Expr>  $rules
     */
    public static function photo(string $model = 'photo', ?string $label = null, bool $multiple = false, ?string $to = null, array $rules = []): Node
    {
        return self::file($model, $label, $rules, $multiple, ['image'], $to)->as('photo');
    }

    /**
     * Somebody writes their name with a finger, and it is sent to your API as a picture.
     *
     * @param  list<string|Expr>  $rules
     */
    public static function signature(string $model = 'signature', string|Expr|null $label = null, ?string $to = null, array $rules = []): Node
    {
        return new Node('signature', ['label' => self::label($model, $label), 'rules' => self::rules($rules), 'to' => $to === null ? null : Action::endpoint($to)], model: $model);
    }

    /**
     * Places on a map, each with `lat` and `lng`. onTap() is about one of them: `{{event.id}}`.
     *
     * @param  Expr|string  $places  Such as `data.shops`.
     * @param  string  $title  What each is called: `name`.
     */
    public static function map(Expr|string $places, string $title = 'name', int $height = 300, ?float $zoom = null): Node
    {
        return new Node('map', ['items' => self::items($places), 'name' => $title, 'height' => $height, 'zoom' => $zoom]);
    }

    /**
     * Choosing one place on a map. It is kept as `{lat, lng}`.
     *
     * @param  array{float, float}|null  $near  Where the map opens, latitude first.
     * @param  list<string|Expr>  $rules
     */
    public static function place(string $model = 'place', string|Expr|null $label = null, ?array $near = null, int $height = 300, array $rules = []): Node
    {
        return new Node('place', ['label' => self::label($model, $label), 'near' => $near, 'height' => $height, 'rules' => self::rules($rules)], model: $model);
    }

    /** @param float $ratio Width to height, until the video itself is known. */
    public static function video(string|Expr $url, float $ratio = 16 / 9, bool $autoplay = false): Node
    {
        return new Node('video', ['url' => $url, 'ratio' => round($ratio, 4), 'autoplay' => $autoplay ?: null]);
    }

    /**
     * One template per entry of a small list already in state: `Ui::each('data.lines', ...)`. For anything long, use list().
     *
     * The entry is `{{item}}` and its position `{{index}}`. In an each() inside another,
     * `$as` tells them apart: `line` gives `{{line.qty}}` and `{{line_index}}`.
     *
     * In a scroll() the entries stand next to each other.
     *
     * @param  string  $layout  column, or wrap for tags
     */
    public static function each(Expr|string $items, Node $template, Space|int $gap = Space::Sm, string $as = 'item', string $layout = 'column'): Node
    {
        if (! preg_match('/^[a-z]\w*$/', $as) || in_array($as, ['state', 'shared', 'params', 'event', 'index'], true)) {
            throw new PixavelException("each() cannot call its entry `{$as}`.");
        }

        return new Node('each', ['items' => self::items($items), 'gap' => $gap, 'as' => $as === 'item' ? null : $as, 'layout' => $layout === 'column' ? null : $layout], [$template]);
    }

    /**
     * A list the app loads from an endpoint, page by page, drawing only the rows on screen.
     *
     * When `$query` depends on state (a search box, a filter), a change reloads the list
     * after a short pause. The app's host says how its API numbers pages.
     *
     * @param  array<string, mixed>  $query
     * @param  int  $columns  More than one makes it a grid.
     * @param  bool  $reverse  The first row stands at the bottom, as in a chat.
     */
    public static function list(string $url, Node $item, array $query = [], ?Node $header = null, ?Node $empty = null, string $id = 'list', int $perPage = 20, int $columns = 1, Space|int $gap = Space::Sm, Space|int|null $pad = Space::Md, bool $reverse = false): Node
    {
        return (new Node('list', [
            'url' => Action::endpoint($url), 'query' => $query, 'id' => $id, 'perPage' => $perPage,
            'reverse' => $reverse ?: null, 'columns' => $columns > 1 ? $columns : null, 'gap' => $gap, 'pad' => $pad,
        ], [$item]))->slot('header', $header)->slot('empty', $empty);
    }

    /**
     * Rows and columns. The headings and the first column stay in sight, a heading with
     * `sort` sorts when tapped, and on a phone too narrow for the columns every row becomes
     * a card. Runs `onTap()` with the row as `{{item}}`.
     *
     *   Ui::table('api/products')->col('name')->sortable()->col('price')->format('money')->search()
     *
     * {@see Table} has the rest of that. Or with every column in one go:
     *
     *   Ui::table('api/products', [
     *       Ui::col('Name', '{{item.name}}', sort: 'name'),
     *       Ui::col('Price', Expr::path('item.price')->format('money'), sort: 'price', align: 'end'),
     *       Ui::col('', Ui::badge('{{item.status}}')),
     *   ], select: 'state.picked')
     *
     * From an endpoint it loads page by page and scrolls by itself, as list() does, and your
     * API gets `sort=price`, or `sort=-price` for the highest first. With an Expr it shows a
     * list that is in state already, `$perPage` rows and then a button for more, and may
     * stand anywhere in a page.
     *
     * @param  list<array{label: string|Expr, node: Node, sort: string|null, width: int|null, align: string|null}>  $columns
     * @param  string|null  $select  Rows can be chosen, and their keys are kept here.
     * @param  array<string, mixed>  $query
     * @param  string|null  $sort  The order to begin with.
     * @param  string  $key  The field that tells two rows apart.
     * @param  bool  $cards  False keeps the columns on a narrow phone too.
     */
    public static function table(string|Expr $rows, array $columns = [], ?string $select = null, array $query = [], ?string $sort = null, ?Node $header = null, ?Node $empty = null, string $id = 'table', int $perPage = 50, string $key = 'id', bool $cards = true): Table
    {
        $isRemote = is_string($rows);

        return (new Table('table', [
            'url' => $isRemote ? Action::endpoint($rows) : null, 'items' => $isRemote ? null : $rows,
            'columns' => array_map(fn ($c) => array_filter(['label' => $c['label'], 'sort' => $c['sort'], 'width' => $c['width'], 'align' => $c['align']], fn ($v) => $v !== null), $columns),
            'query' => $query, 'sort' => $sort, 'id' => $isRemote ? $id : null, 'perPage' => $perPage,
            'key' => $key === 'id' ? null : $key, 'narrow' => $cards ? null : 'scroll',
        ], array_column($columns, 'node'), $select))->slot('header', $header)->slot('empty', $empty);
    }

    /**
     * A column of a table().
     *
     * @param  string|Expr|Node  $cell  Text, or any piece: a badge, a button, a field.
     * @param  string|null  $sort  The field to sort by when the heading is tapped.
     * @param  string|null  $align  `end` for numbers
     * @return array{label: string|Expr, node: Node, sort: string|null, width: int|null, align: string|null}
     */
    public static function col(string|Expr $label, string|Expr|Node $cell, ?string $sort = null, ?int $width = null, ?string $align = null): array
    {
        $node = $cell instanceof Node ? $cell : self::text($cell, maxLines: 2, align: $align);

        return compact('label', 'node', 'sort', 'width', 'align');
    }

    /* For home pages */

    /**
     * Slides, one at a time, with dots below: pieces, or a list in state with a template.
     *
     *   Ui::carousel(Expr::path('state.offers'), Ui::cover('{{item.image}}', [Ui::text('{{item.title}}')]), every: 5)
     *
     * @param  list<Node>|Expr|string  $slides  Or a path to the list, such as `data.offers`.
     * @param  float  $ratio  How much wider than high.
     * @param  int  $every  Seconds after which it turns by itself, until somebody touches it. 0 is never.
     */
    public static function carousel(array|Expr|string $slides, ?Node $template = null, float $ratio = 2, int $every = 0): Node
    {
        $slides = is_string($slides) ? self::items($slides) : $slides;
        if ($slides instanceof Expr xor $template !== null) {
            throw new PixavelException('A carousel takes a list of pieces, or a list in state and a template for each entry.');
        }
        if ($every !== 0 && $every < 3) {
            throw new PixavelException('A slide needs at least 3 seconds to be read.');
        }

        return new Node('carousel', ['items' => $slides instanceof Expr ? $slides : null, 'ratio' => $ratio, 'every' => $every ?: null], $slides instanceof Expr ? array_filter([$template]) : $slides);
    }

    /**
     * A picture with words over it. The words are light and the picture is darkened below
     * them, so they can be read on any picture.
     *
     * @param  list<Node>  $children
     */
    public static function cover(string|Expr $url, array $children = [], int $height = 180): Node
    {
        return new Node('cover', compact('url', 'height'), $children);
    }

    /**
     * A chart of a list in state.
     *
     *   Ui::chart('line', Expr::path('state.months'), 'month', ['sales' => 'Sales', 'costs' => 'Costs'], 'money')
     *
     * @param  string  $kind  column for amounts over time, line for a course, bar for names that
     *                        are words, donut for the parts of a whole
     * @param  string  $label  The field with each entry's name.
     * @param  string|array<string, string>  $value  The field with its amount, or several: field => name
     * @param  string|null  $format  How amounts are said, such as `money` if the app has that.
     */
    public static function chart(string $kind, Expr|string $items, string $label = 'label', string|array $value = 'value', ?string $format = null, int $height = 200): Node
    {
        $series = is_string($value) ? [$value => $value] : $value;
        if (! in_array($kind, ['column', 'line', 'bar', 'donut'], true)) {
            throw new PixavelException("A chart is a column, line, bar or donut, and not a `{$kind}`.");
        }
        if ($series === [] || count($series) > ($kind === 'donut' ? 1 : 6)) {
            throw new PixavelException($kind === 'donut' ? 'A donut shows the parts of one amount.' : 'A chart has one to six amounts; more cannot be told apart.');
        }

        $items = self::items($items);

        return new Node('chart', compact('kind', 'items', 'label', 'series', 'format', 'height'));
    }

    /**
     * @param  array<string|int, string>|Expr  $options
     * @return list<array{value: string|int, label: string}>|Expr
     */
    private static function options(array|Expr $options): array|Expr
    {
        return $options instanceof Expr
            ? $options
            : array_map(fn ($value, $label) => ['value' => $value, 'label' => $label], array_keys($options), array_values($options));
    }

    /** `state.lines`, or an Expr that gives a list. */
    private static function items(Expr|string $items): Expr
    {
        return is_string($items) ? Expr::path(str_contains($items, '.') ? $items : "state.{$items}") : $items;
    }

    /** A control named with one word is called that, unless something else is said. */
    private static function label(string $model, string|Expr|null $label): string|Expr|null
    {
        return $label ?? (str_contains($model, '.') ? null : self::headline($model));
    }

    /**
     * "First name" for `first_name`, and "Customer" for `customer_id` or `order.customer`.
     *
     * @internal
     */
    public static function headline(string $name): string
    {
        $words = preg_replace(['/^.*\./', '/_id$/', '/(?<=[a-z\d])(?=[A-Z])/', '/[_-]+/'], ['', '', ' ', ' '], $name);

        return ucfirst(strtolower(trim((string) $words)));
    }

    private const RULES = '/^(required|accepted|email|url|number|integer|digits(:\d+)?|(min|max):-?\d+(\.\d+)?|(min|max|same|after|before):.*\{\{.+\}\}.*|(after|before):\d{4}-\d\d-\d\d)$/';

    /**
     * @param  list<string|Expr>  $rules
     * @return list<string|Expr>
     */
    private static function rules(array $rules): array
    {
        self::checkRules($rules);

        return $rules;
    }

    /**
     * @internal
     *
     * @param  list<string|Expr>  $rules
     */
    public static function checkRules(array $rules): void
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && ! preg_match(self::RULES, $rule) && ! in_array(explode(':', $rule, 2)[0], self::$rules, true)) {
                throw new PixavelException("The app does not know the rule `{$rule}`. Check it on the server, or add it to the app and name it with Ui::rule().");
            }
        }
    }
}
