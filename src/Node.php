<?php

namespace Pixavel;

use Pixavel\Concerns\DoesThings;
use Pixavel\Concerns\IsControl;
use Pixavel\Concerns\Macroable;
use Pixavel\Enums\Tone;
use Pixavel\Exceptions\PixavelException;

/**
 * One piece of a page. Made by {@see Ui}; the methods here are what every piece shares.
 */
class Node
{
    use DoesThings, IsControl, Macroable;

    /** Pieces whose children are drawn once for every row. */
    private const REPEATS = ['each', 'list', 'table'];

    /** @var array<string, list<Action>> */
    private array $on = [];

    /** @var array<string, list<Node>> */
    private array $slots = [];

    private ?Expr $when = null;

    private ?Node $fallback = null;

    /**
     * @param  array<string, mixed>  $props
     * @param  list<Node>  $children
     */
    final public function __construct(
        protected string $type,
        protected array $props = [],
        protected array $children = [],
        protected ?string $model = null,
    ) {}

    /** Shown only while this holds. A hidden piece takes no room. */
    public function when(Expr $condition): static
    {
        return $this->copy(fn (self $n) => $n->when = $condition);
    }

    /**
     * Shown only while a field is filled in or on, or has this value:
     * `->showIf('notify')`, `->showIf('kind', 'fixed')`. For more, use when().
     */
    public function showIf(string $field, mixed $is = null): static
    {
        $value = Expr::path(self::readable($field));

        return $this->alsoWhen(func_num_args() > 1 ? $value->is($is) : $value->isNotEmpty());
    }

    public function hideIf(string $field, mixed $is = null): static
    {
        $value = Expr::path(self::readable($field));

        return $this->alsoWhen(func_num_args() > 1 ? $value->isNot($is) : $value->isEmpty());
    }

    /** @internal */
    public function alsoWhen(Expr $condition): static
    {
        return $this->when($this->when === null ? $condition : Expr::all($this->when, $condition));
    }

    /** Shows its value as a `date`, `datetime`, `time`, `number`, or in a way the app adds. */
    public function format(string $kind): static
    {
        return $this->prop('text', $this->value('format()')->format($kind));
    }

    /**
     * Colours a badge or text by its value: `->tones(['open' => Tone::Success])`.
     *
     * @param  array<string|int, Tone|string>  $tones
     */
    public function tones(array $tones, Tone|string $other = Tone::Muted): static
    {
        return $this->prop('tone', $this->value('tones()')->match($tones, $other));
    }

    /** The one value that a text or badge shows. */
    private function value(string $for): Expr
    {
        $text = $this->props['text'] ?? throw new PixavelException("{$for} is for text and badges, and this is a {$this->type}.");

        return match (true) {
            $text instanceof Expr => $text,
            preg_match('/^\{\{\s*([\w.]+)\s*\}\}$/', $text, $found) === 1 => Expr::path($found[1]),
            default => throw new PixavelException("{$for} needs a text that is one value, like `{{item.total}}`, and not `{$text}`."),
        };
    }

    public function number(): static
    {
        return $this->format('number');
    }

    public function date(): static
    {
        return $this->format('date');
    }

    /**
     * A search box above a list or table. Your API gets what is typed as `search`.
     */
    public function search(string $hint = 'Search', string $as = 'search'): static
    {
        if (! isset($this->props['url'])) {
            throw new PixavelException("search() is for a list or table from an endpoint, and this is a {$this->type}".($this->type === 'table' ? ' of state.' : '.'));
        }
        $box = Ui::field('search', hint: $hint, icon: 'search')->notSent();
        $header = $this->slots['header'][0] ?? null;

        return $this->slot('header', $header === null ? $box : Ui::column([$box, $header]))
            ->prop('query', [...$this->props['query'] ?? [], $as => '{{state.search}}']);
    }

    public function onTap(Action ...$actions): static
    {
        return $this->on('tap', ...$actions);
    }

    /** A field, select or toggle got a new value; read it as `{{event}}`. */
    public function onChange(Action ...$actions): static
    {
        return $this->on('change', ...$actions);
    }

    /** "Done" on a field's keyboard, or the last button of steps(). */
    public function onSubmit(Action ...$actions): static
    {
        return $this->on('submit', ...$actions);
    }

    /** A line of help below a control. */
    public function helper(string|Expr $text): static
    {
        return $this->prop('helper', $text);
    }

    /** A control that cannot be used is not checked either. */
    public function disabled(bool|Expr $disabled = true): static
    {
        return $this->prop('disabled', $disabled);
    }

    /** A date, time, select or lookup that can be made empty again. */
    public function clearable(): static
    {
        return $this->prop('clearable', true);
    }

    /**
     * Your own words for a control's mistakes: `['min' => 'Too short to be a name.']`.
     *
     * @param  array<string, string>  $messages  rule => what to say
     */
    public function messages(array $messages): static
    {
        return $this->prop('messages', $messages);
    }

    public function on(string $event, Action ...$actions): static
    {
        return $this->copy(fn (self $n) => $n->on[$event] = array_values($actions));
    }

    /** Takes the room its row or column has left. Long text in a row needs it to wrap. */
    public function grow(): static
    {
        return $this->prop('grow', true);
    }

    public function prop(string $name, mixed $value): static
    {
        return $this->copy(fn (self $n) => $n->props[$name] = $value);
    }

    /** Named parts, e.g. a list's header. */
    public function slot(string $name, ?Node ...$nodes): static
    {
        $nodes = array_values(array_filter($nodes));

        return $nodes ? $this->copy(fn (self $n) => $n->slots[$name] = $nodes) : $this;
    }

    /** What an app too old to know this piece draws instead. */
    public function fallback(Node $node): static
    {
        return $this->copy(fn (self $n) => $n->fallback = $node);
    }

    /**
     * @param  Build|null  $build  The page around it, which passes this down by itself.
     * @return array<string, mixed>
     */
    public function toArray(?Build $build = null): array
    {
        return $this->toWire($build);
    }

    /** @return array<string, mixed> */
    final protected function toWire(?Build $build): array
    {
        $build ??= Build::of($this);
        $this->bringState($build);
        $that = $this->withSteps($build);

        $props = array_filter($that->props, fn ($v) => $v !== null && $v !== []);
        $isRepeated = in_array($this->type, self::REPEATS, true) || $this->type === 'carousel' && isset($props['items']);
        $many = fn (array $nodes, Build $build) => array_map(fn (Node $n) => $n->toArray($build), array_values($nodes));

        // Only what is set goes on the wire.
        return array_filter([
            'type' => $this->type,
            'props' => Expr::compile(Texts::in($props)),
            'model' => $this->model === null ? null : Expr::compile(Action::statePath($this->model)),
            'if' => $this->when === null ? null : Expr::compile($this->when),
            'on' => array_map(fn (array $actions) => array_map(fn (Action $a) => $a->toArray($build), $actions), $that->on),
            'slots' => array_map(fn (array $nodes) => $many($nodes, $build), $this->slots),
            'children' => $many($this->children, $isRepeated ? $build->repeated() : $build),
            // With all that was said about the photo since: that it is required, and what follows.
            'fallback' => ($this->fallback ?? ($this->type === 'photo' ? $this->as('file') : null))?->toArray($build),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** @internal A list scrolls by itself and has room around it already. */
    public function fillsPage(): bool
    {
        return in_array($this->type, ['list', 'table'], true) && isset($this->props['url']);
    }

    /** @internal The same with another name, for an app that has something better. */
    public function as(string $type): static
    {
        return $this->copy(fn (self $n) => $n->type = $type);
    }

    protected function copy(callable $change): static
    {
        $copy = clone $this;
        $change($copy);

        return $copy;
    }
}
