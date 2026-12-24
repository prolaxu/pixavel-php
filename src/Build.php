<?php

namespace Pixavel;

use ArrayObject;
use Pixavel\Exceptions\PixavelException;

/**
 * What pieces and actions need to know about the page around them while they become JSON:
 * the fields of the form they are in, and the state that fields and buttons bring along.
 *
 * @internal
 */
final class Build
{
    /**
     * @param  ArrayObject<string, mixed>  $state  Each name with its first value. One for the whole page.
     * @param  array<string, Expr>  $fields  What submit() sends from here.
     */
    private function __construct(private readonly ArrayObject $state, private readonly array $fields, private readonly bool $isRepeated) {}

    public static function of(Node ...$nodes): self
    {
        return (new self(new ArrayObject, [], false))->form(...$nodes);
    }

    /** A page or a popup. Each checks and sends its own fields, over the same state. */
    public function form(Node ...$nodes): self
    {
        return new self($this->state, array_merge(...array_map(fn (Node $n) => $n->sent(), array_values($nodes))), false);
    }

    /** In the template of a list, which is one piece here and many on the phone. */
    public function repeated(): self
    {
        return new self($this->state, $this->fields, true);
    }

    /** A control that brings its own state. */
    public function add(string $name, mixed $first): void
    {
        if ($this->isRepeated) {
            throw new PixavelException("The field `{$name}` is in a list, where every row would share it. Write where the row keeps it, like `state.lines.{{index}}.{$name}`.");
        }
        if (isset($this->state[$name]) && $this->state[$name] !== $first) {
            throw new PixavelException("Two fields are called `{$name}` and begin with different values.");
        }
        $this->state[$name] = $first;
    }

    /** State that is true while a request runs, or null in a list, where all rows would show it. */
    public function busy(string $seed): ?string
    {
        if ($this->isRepeated) {
            return null;
        }
        $name = '_busy_'.hash('crc32b', $seed);
        $this->state[$name] = false;

        return "state.{$name}";
    }

    /** @return array<string, Expr> */
    public function fields(): array
    {
        return $this->fields;
    }

    /** @return array<string, mixed> */
    public function state(): array
    {
        return $this->state->getArrayCopy();
    }
}
