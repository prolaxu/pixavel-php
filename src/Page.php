<?php

namespace Pixavel;

use Pixavel\Concerns\HasSettings;
use Pixavel\Exceptions\PixavelException;
use stdClass;

/**
 * One page of the app.
 *
 * A page describes the UI and nothing else: rows and records come from your normal API
 * when it opens. That is what lets the app keep the page and open it again without a
 * request, so never put a user's data in body().
 *
 *   class OfferPage extends Page
 *   {
 *       public string $title = 'Offer';
 *       public string $load = 'api/offers/{{params.id}}';
 *
 *       public function body(): array
 *       {
 *           return [Ui::title('{{data.name}}'), Ui::text('{{data.ends_at}}')->date()];
 *       }
 *   }
 *
 * Public properties a page may set, each with the default it has otherwise:
 *
 *   string $name          from the class: OfferFormPage is `offer-form`
 *   string $title         from the name: "Offer form"
 *   string $permission    none: everybody who can reach the endpoint may open it
 *   bool   $guest         false
 *   string $load          An endpoint whose `data` the page shows as `{{data.…}}`. The body and
 *                         footer wait for it.
 *   string $fill          An endpoint whose `data` fills the fields named with one word, for a
 *                         form that changes something. Without its `{{params.…}}` it is not
 *                         asked, so the same page also makes something new.
 *   bool   $confirmLeave  false
 *   int    $every         never
 *   array  $listen        nothing: `['orders', 'orders.{{params.id}}']` loads everything again when
 *                         your server says `Pixavel::changed('orders')`
 *
 * Each has a method below as well, for a value that has to be worked out.
 */
abstract class Page
{
    use HasSettings;

    /** The version of ../spec this writes. */
    public const SCHEMA = 1;

    /** Unique, e.g. `offers` or `crm.leads`. */
    public function name(): string
    {
        return (string) $this->setting('name', 'string', null) ?: $this->nameOfClass();
    }

    public function title(): string|Expr
    {
        return (string) $this->setting('title', 'string', Ui::headline($this->name()));
    }

    /** @return Node|array<Node> A list is put below each other, with the usual room around it. */
    abstract public function body(): Node|array;

    /** The ability a user needs to open it, or null for everyone who can reach the endpoint. */
    public function permission(): ?string
    {
        $this->mustNotMisspellPermission();
        $permission = $this->setting('permission', 'string', null);

        return $permission === null ? null : (string) $permission;
    }

    /** Whether it opens before anybody has signed in, in an app with {@see App::login()}. */
    public function guest(): bool
    {
        return (bool) $this->setting('guest', 'bool', false);
    }

    /**
     * Everything `state.…` may name, with its first value. Fields named with one word are
     * in there already; naming one here as well gives it another first value.
     *
     * @return array<string, mixed>
     */
    public function state(): array
    {
        return [];
    }

    /**
     * Run side by side when the page opens, and again when it is pulled down.
     *
     * @return array<Action>
     */
    public function onLoad(): array
    {
        return [];
    }

    /**
     * Buttons in the app bar.
     *
     * @return array<Node>
     */
    public function actions(): array
    {
        return [];
    }

    /** Ask before somebody leaves with changes they did not save. */
    public function confirmLeave(): bool
    {
        return (bool) $this->setting('confirmLeave', 'bool', false);
    }

    /** Seconds after which everything loads again, while the page is in front. */
    public function every(): ?int
    {
        $every = $this->setting('every', 'int', null);

        return $every === null ? null : (int) $every;
    }

    /**
     * Anything for the app's own `buildPage`, such as `['frame' => 'plain']`.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return [];
    }

    /** Kept at the bottom, above the keyboard. */
    public function footer(): ?Node
    {
        return null;
    }

    /**
     * Works with any user object that has `can()`, as Laravel's does. Override for
     * anything else. Your API must still check for itself: this only hides the page.
     */
    public function authorize(mixed $user): bool
    {
        $permission = $this->permission();

        return $permission === null || (is_object($user) && method_exists($user, 'can') && $user->can($permission));
    }

    /**
     * @param  list<string>  $shared  The names `shared.…` may use, as given to {@see Pixavel::shared()}.
     * @return array<string, mixed>
     */
    public function toArray(array $shared = []): array
    {
        $this->permission();   // says so when it is misspelt
        $load = $this->setting('load', 'string', null);
        $body = $this->body();
        $body = is_array($body) ? Ui::stack(array_values($body)) : $body;
        $footer = $this->footer();
        $actions = array_values($this->actions());
        if ($load !== null) {
            $isThere = Expr::path('state.data')->isNotEmpty();
            [$body, $footer] = [$body->alsoWhen($isThere), $footer?->alsoWhen($isThere)];
        }

        $build = Build::of($body, ...array_filter([$footer]), ...$actions);
        $first = array_filter([
            $load === null ? null : Action::get((string) $load)->into('state.data'),
            $this->filling($build),
        ]);

        if (($this->every() ?? 5) < 5) {
            throw new PixavelException("{$this->name()}: every() is in seconds and at least 5, or the phones will wear your server out.");
        }

        $wire = array_filter([
            'schema' => self::SCHEMA,
            'name' => $this->name(),
            'title' => Expr::compile(Texts::one($this->title())),
            'listen' => array_map(self::topic(...), array_values($this->listen())),
            'state' => [],
            'onLoad' => array_map(fn (Action $a) => $a->toArray($build), [...$first, ...array_values($this->onLoad())]),
            'every' => $this->every(),
            'confirmLeave' => $this->confirmLeave() ?: null,
            'options' => $this->options(),
            'actions' => array_map(fn (Node $n) => $n->toArray($build), $actions),
            'body' => $body->toArray($build),
            'footer' => $footer?->toArray($build),
        ], fn ($v) => $v !== null);

        // Known only now: fields and buttons bring some along.
        $state = [...$build->state(), ...$this->state()];
        if ($load !== null) {
            if (array_key_exists('data', $state)) {
                throw new PixavelException("{$this->name()}: \$load keeps what it gets as `data`, so nothing else can be called that.");
            }
            $state['data'] = null;
            $wire = self::dataFromState($wire);
        }
        $wire['state'] = $state;
        $wire = array_filter($wire, fn ($v) => $v !== []);

        (new PageCheck($this->name(), [...array_map(strval(...), array_keys($state)), 'errors'], $shared))->run($wire);

        return $wire;
    }

    /**
     * Topics that load everything on the page again, as soon as {@see Pixavel::changed()}
     * names one of them. Never while somebody is typing over it.
     *
     * @return array<string>
     */
    public function listen(): array
    {
        return $this->topics();
    }

    /** Asks for the record a form changes, and puts each part into the field of that name. */
    private function filling(Build $build): ?Action
    {
        $fill = $this->setting('fill', 'string', null);
        if ($fill === null) {
            return null;
        }
        if ($build->fields() === []) {
            throw new PixavelException("{$this->name()}: \$fill has no field to fill. It is for those named with one word, like `Ui::field('name')`.");
        }
        if ($this->every() !== null) {
            throw new PixavelException("{$this->name()}: \$fill and \$every together would fill the fields again while somebody types.");
        }
        preg_match_all('/\{\{\s*(params\.[\w.]+)\s*\}\}/', (string) $fill, $params);
        $get = Action::get((string) $fill)->then(...array_map(
            fn (string $name) => Action::set($name, Expr::path("event.data.{$name}")),
            array_keys($build->fields()),
        ));

        return $params[1] === [] ? $get : $get->when(Expr::all(...array_map(fn (string $p) => Expr::path($p)->isNotEmpty(), $params[1])));
    }

    private static function topic(string $topic): mixed
    {
        Pixavel::checkTopic((string) preg_replace('/\{\{.*?\}\}/', 'x', $topic));

        return Expr::compile($topic);
    }

    /**
     * `data.…` is short for the state that $load fills.
     *
     * @param  array<mixed>  $wire
     * @return array<mixed>
     */
    private static function dataFromState(array $wire): array
    {
        foreach ($wire as $key => $value) {
            $wire[$key] = match (true) {
                $key === '$' && is_string($value) && preg_match('/^data(\.|$)/', $value) === 1 => "state.{$value}",
                $value instanceof stdClass => (object) self::dataFromState((array) $value),
                is_array($value) => self::dataFromState($value),
                default => $value,
            };
        }

        return $wire;
    }
}
