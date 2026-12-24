<?php

namespace Pixavel;

use Pixavel\Concerns\Macroable;

/**
 * One piece of a page. Made by {@see Ui}; the methods here are what every piece shares.
 */
class Node
{
    use Macroable;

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
        private readonly string $type,
        private array $props = [],
        private readonly array $children = [],
        private readonly ?string $model = null,
    ) {}

    /** Shown only while this holds. A hidden piece takes no room. */
    public function when(Expr $condition): static
    {
        return $this->copy(fn (self $n) => $n->when = $condition);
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

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $props = array_filter($this->props, fn ($v) => $v !== null && $v !== []);
        $many = fn (array $nodes) => array_map(fn (Node $n) => $n->toArray(), array_values($nodes));

        // Only what is set goes on the wire.
        return array_filter([
            'type' => $this->type,
            'props' => Expr::compile($props),
            'model' => $this->model === null ? null : Expr::compile(Action::statePath($this->model)),
            'if' => $this->when === null ? null : Expr::compile($this->when),
            'on' => array_map(fn (array $actions) => array_map(fn (Action $a) => $a->toArray(), $actions), $this->on),
            'slots' => array_map($many, $this->slots),
            'children' => $many($this->children),
            'fallback' => $this->fallback?->toArray(),
        ], fn ($v) => $v !== null && $v !== []);
    }

    protected function copy(callable $change): static
    {
        $copy = clone $this;
        $change($copy);

        return $copy;
    }
}
