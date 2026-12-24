<?php

namespace Pixavel;

use Pixavel\Concerns\Macroable;
use Pixavel\Exceptions\PixavelException;

/**
 * Something the app does: on a tap, when a page opens, after a request.
 *
 *   Action::post('api/offers', ['name' => '{{state.form.name}}'])
 *       ->loading('state.saving')
 *       ->then(Action::toast('Saved'), Action::back())
 *
 * Steps in one list run in order. A request that fails, a form that is not filled in or a
 * question answered with no stops the ones after it.
 */
class Action
{
    use Macroable;

    /** @var list<Action> */
    private array $then = [];

    /** @var list<Action> */
    private array $catch = [];

    private ?Node $node = null;

    private bool $sendsFields = false;

    /** @param array<string, mixed> $args */
    final protected function __construct(private readonly string $do, private array $args = []) {}

    /**
     * A step of your own, done by the action of that name in the app:
     * `Action::make('vibrate', ['ms' => 50])`.
     *
     * @param  array<string, mixed>  $args
     */
    public static function make(string $do, array $args = []): static
    {
        return new static($do, $args);
    }

    /** @param array<string, mixed> $query */
    public static function get(string $url, array $query = []): static
    {
        return self::request('GET', $url, ['query' => $query]);
    }

    /** @param array<string, mixed>|Expr|string $body Named values, or `{{state.form}}` for a whole form. */
    public static function post(string $url, array|Expr|string $body = []): static
    {
        return self::request('POST', $url, ['body' => $body]);
    }

    /** @param array<string, mixed>|Expr|string $body Named values, or `{{state.form}}` for a whole form. */
    public static function put(string $url, array|Expr|string $body = []): static
    {
        return self::request('PUT', $url, ['body' => $body]);
    }

    public static function delete(string $url): static
    {
        return self::request('DELETE', $url);
    }

    /**
     * Sends every field of the page or popup it is in that is named with one word, once all
     * of them are right. `$with` goes along, or takes a field's place.
     *
     *   Ui::steps([...])->onSubmit(Action::submit('api/accounts')->catch(...))
     *
     * A lookup() or file() of one record sends its id. Your API decides what it accepts.
     *
     * @param  array<string, mixed>  $with
     */
    public static function submit(string $url, string $method = 'POST', array $with = []): static
    {
        if (! in_array($method = strtoupper($method), ['POST', 'PUT'], true)) {
            throw new PixavelException("submit() sends with POST or PUT, and not with {$method}.");
        }
        $action = self::request($method, $url, ['body' => $with])->validate();
        $action->sendsFields = true;

        return $action;
    }

    /**
     * A Pixavel page by name, or whatever else the app's host understands.
     *
     * Steps in `then()` run when the person comes back, so a list can refresh itself:
     * `Action::navigate('offer-form')->then(Action::refresh())`.
     *
     * @param  array<string, mixed>  $params
     * @param  bool  $replace  Leave no way back to this page, as after signing in.
     */
    public static function navigate(string $to, array $params = [], bool $replace = false): static
    {
        return new static('navigate', ['to' => $to, 'params' => $params, 'replace' => $replace ?: null]);
    }

    /**
     * Closes the sheet on top, or else the page. A result goes to whoever opened it:
     * `Action::navigate('pick-customer')->into('state.customer')`.
     */
    public static function back(mixed $result = null): static
    {
        return new static('back', ['result' => $result]);
    }

    public static function set(string $path, mixed $value): static
    {
        return new static('set', ['path' => self::statePath($path), 'value' => $value]);
    }

    public static function toggle(string $path): static
    {
        return self::set($path, Expr::path(self::statePath($path))->isEmpty());
    }

    /** Adds an entry to a list in state. */
    public static function append(string $path, mixed $value): static
    {
        return new static('append', ['path' => self::statePath($path), 'value' => $value]);
    }

    /** Takes one entry out of a list in state, by its position. */
    public static function remove(string $path, int|string $index = '{{index}}'): static
    {
        return new static('remove', ['path' => self::statePath($path), 'index' => $index]);
    }

    /** Puts an entry of a list one place up (-1) or down (1). */
    public static function move(string $path, int $by, int|string $index = '{{index}}'): static
    {
        return new static('move', ['path' => self::statePath($path), 'index' => $index, 'by' => $by]);
    }

    /**
     * Slides up over the page. It shares the page's state and checks its own fields. A
     * list in it makes a picker: `back('{{item}}')` on a row, and `into()` here.
     *
     * To edit something that can still be cancelled, edit a copy:
     *
     *   Action::set('state.draft', '{{item}}'),
     *   Action::sheet(Ui::column([
     *       Ui::field('state.draft.name', 'Name', rules: ['required']),
     *       Ui::button('Save')->onTap(Action::set('state.rows.{{index}}', '{{state.draft}}')->validate()->then(Action::back())),
     *   ]))
     *
     * @param  bool  $confirmLeave  Ask before it closes with changes that were not saved.
     */
    public static function sheet(Node $node, bool $confirmLeave = false): static
    {
        return self::popup('sheet', $node, ['confirmLeave' => $confirmLeave ?: null]);
    }

    /**
     * The same in the middle of the screen, or with `$full` all over it.
     */
    public static function dialog(Node $node, string|Expr|null $title = null, bool $full = false, bool $confirmLeave = false): static
    {
        return self::popup('dialog', $node, ['title' => $title, 'full' => $full ?: null, 'confirmLeave' => $confirmLeave ?: null]);
    }

    /** @param array<string, mixed> $args */
    private static function popup(string $kind, Node $node, array $args): static
    {
        $popup = new static($kind, $args);
        $popup->node = $node;

        return $popup;
    }

    public static function toast(string $message, Enums\Tone|string|null $tone = null): static
    {
        return new static('toast', ['message' => $message, 'tone' => $tone]);
    }

    /** Asks first; what follows runs only on yes. */
    public static function confirm(string $title, ?string $message = null, ?string $yes = null, ?string $no = null, bool $danger = false): static
    {
        return new static('confirm', ['title' => $title, 'message' => $message, 'yes' => $yes, 'no' => $no, 'danger' => $danger ?: null]);
    }

    /** Reloads a list on this page by its id, or all of them. */
    public static function refresh(?string $list = null): static
    {
        return new static('refresh', ['list' => $list]);
    }

    /**
     * Keeps the token your API gave and opens the app again as that person. Nothing after
     * it runs. The app needs a session: see "Signing in" in pixavel-dart.
     *
     *   Action::post('api/login', ['email' => '{{state.email}}', 'password' => '{{state.password}}'])
     *       ->validate()->loading('state.busy')
     *       ->then(Action::signIn(shared: ['me' => '{{event.user}}']))
     *
     * It reads `token` and `user.id` from the answer; say so if yours are called something else.
     *
     * With a refresh token, one that ran out is replaced without the person noticing: the app
     * posts `refresh_token` to that address and takes `token`, and `refresh_token` if there is
     * a new one, from the answer.
     *
     *   Action::signIn(refreshUrl: 'api/refresh')
     *
     * @param  string|Expr  $user  What tells people apart. Pages and shared state are kept for each.
     * @param  array<string, mixed>  $shared  Written to `shared.…` for the pages that open now.
     */
    public static function signIn(
        string|Expr $token = '{{event.token}}',
        string|Expr $user = '{{event.user.id}}',
        array $shared = [],
        string|Expr|null $refresh = null,
        ?string $refreshUrl = null,
    ): static {
        if ($refresh !== null && $refreshUrl === null) {
            throw new PixavelException('A refresh token needs refreshUrl, the address that takes it.');
        }
        $refresh ??= $refreshUrl === null ? null : '{{event.refresh_token}}';

        return new static('sign_in', ['token' => $token, 'user' => $user, 'shared' => $shared, 'refresh' => $refresh, 'refresh_url' => $refreshUrl]);
    }

    /**
     * Takes the token and everything kept for the person off the phone. Tell your API first,
     * so that the token ends: `Action::post('api/logout')->then(Action::signOut())`.
     */
    public static function signOut(): static
    {
        return new static('sign_out');
    }

    /**
     * Something only the app can do: call, scan, pick a file, sign in. The app's host
     * handles the name, and `into()` keeps what it gives back.
     *
     * @param  array<string, mixed>  $args
     */
    public static function native(string $name, array $args = []): static
    {
        return new static('native', ['name' => $name, 'args' => $args]);
    }

    /**
     * Where the answer goes. `$from` picks a part of a response; `data` is the usual one. A
     * popup or page closed without an answer leaves what is there.
     */
    public function into(string $path, ?string $from = 'data'): static
    {
        return $this->with(['into' => self::statePath($path), 'from' => $this->do === 'request' ? $from : null]);
    }

    /** True while the step runs. A second tap in that time is ignored; a second get() replaces the first. */
    public function loading(string $path): static
    {
        return $this->with(['loading' => self::statePath($path)]);
    }

    /** Checks the fields around it first, and stops if one is wrong. */
    public function validate(): static
    {
        return $this->with(['validate' => true]);
    }

    public function when(Expr $condition): static
    {
        return $this->with(['if' => $condition]);
    }

    /** Runs when this has worked. The response is `{{event}}`. */
    public function then(Action ...$actions): static
    {
        $copy = clone $this;
        $copy->then = [...$this->then, ...array_values($actions)];

        return $copy;
    }

    /** Runs when a request failed. Without this the app shows the server's message. */
    public function catch(Action ...$actions): static
    {
        $copy = clone $this;
        $copy->catch = [...$this->catch, ...array_values($actions)];

        return $copy;
    }

    /**
     * Opens the camera and gives the code it reads, as `{{event}}` or `into()` some state.
     * Nothing after it happens when the person goes back without one.
     *
     * @param  list<string>  $kinds  Only these: `qr`, `ean13`, `ean8`, `code128`, `code39`, `upca`.
     */
    public static function scan(array $kinds = []): static
    {
        return new static('scan', ['kinds' => $kinds]);
    }

    /** Shows the whole app in another language, or in the phone's own without one. */
    public static function language(?string $to = null): static
    {
        return self::native('language', ['to' => $to]);
    }

    /** @internal */
    public function isRequest(): bool
    {
        return $this->do === 'request';
    }

    /** @internal */
    public function sendsFields(): bool
    {
        return $this->sendsFields;
    }

    /**
     * What tells one button's request from another's.
     *
     * @internal
     *
     * @return list<mixed>
     */
    public function address(): array
    {
        return [$this->do, $this->args['method'] ?? null, $this->args['url'] ?? null];
    }

    /**
     * @param  Build|null  $build  The page around it, which passes this down by itself.
     * @return array<string, mixed>
     */
    public function toArray(?Build $build = null): array
    {
        $build ??= Build::of();
        $args = $this->args;
        if ($this->sendsFields) {
            $args['body'] = [...$build->fields(), ...$args['body']];
        }

        $wire = ['do' => $this->do];
        foreach (Texts::in($args) as $key => $value) {
            // Nothing to send is left out, but setting something to nothing is said.
            if ($key === 'value' || ($value !== null && $value !== [])) {
                $wire[$key] = Expr::compile($value);
            }
        }
        if ($this->node !== null) {
            $wire['node'] = $this->node->toArray($build->form($this->node));
        }
        if ($this->then) {
            $wire['then'] = array_map(fn (Action $a) => $a->toArray($build), $this->then);
        }
        if ($this->catch) {
            $wire['catch'] = array_map(fn (Action $a) => $a->toArray($build), $this->catch);
        }

        return $wire;
    }

    /** @param array<string, mixed> $args */
    private static function request(string $method, string $url, array $args = []): static
    {
        return new static('request', ['method' => $method, 'url' => self::endpoint($url), ...$args]);
    }

    /** @param array<string, mixed> $args */
    private function with(array $args): static
    {
        $copy = clone $this;
        $copy->args = [...$this->args, ...$args];

        return $copy;
    }

    /**
     * Requests carry the person's token, so they only ever go to our own API.
     *
     * @internal
     */
    public static function endpoint(string $url): string
    {
        if (! preg_match('#^/?[A-Za-z0-9]#', $url) || str_contains($url, '://')) {
            throw new PixavelException("`{$url}` must be a path on our own API, like `api/offers`.");
        }

        return ltrim($url, '/');
    }

    /**
     * `name` for `state.name`, `state.form.name`, `shared.cart`, or inside each() `state.lines.{{index}}.qty` and
     * `state.answers.{{item.key}}`.
     *
     * @internal
     */
    public static function statePath(string $path): string
    {
        $path = preg_match('/^\w+$/', $path) ? "state.{$path}" : $path;
        if (! preg_match('/^(state|shared)\.\w+(\.(\w+|\{\{\s*\w+(\.\w+)*\s*\}\}))*$/', $path)) {
            throw new PixavelException("`{$path}` cannot be written to. Only `state.…` and `shared.…` can.");
        }

        return $path;
    }
}
