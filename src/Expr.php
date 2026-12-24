<?php

namespace Pixavel;

use BackedEnum;
use Pixavel\Concerns\Macroable;
use Pixavel\Exceptions\PixavelException;
use stdClass;

/**
 * A value the phone works out, because it depends on state or on a list row.
 *
 * Plain text does not need this class: any string may hold `{{path}}`, and it is
 * split into its parts here, once, so the app never parses text while drawing.
 *
 *   'Due {{item.due_date}}'                      text with a value in it
 *   Expr::path('item.status')->is('open')        a condition
 *   Expr::path('item.status')->match(['open' => Tone::Success], Tone::Muted)
 *
 * There is no eval on either side: an expression is data with a fixed set of
 * operations, and ../spec/README.md says what each one gives.
 */
class Expr
{
    use Macroable;

    private const PATH = '/^[A-Za-z_]\w*(\.\w+)*$/';

    /**
     * With the words it may give, as in `->then('Open', 'Closed')`, and not those it compares.
     *
     * @internal
     *
     * @param  callable(mixed): mixed  $change
     */
    public function withWords(callable $change): static
    {
        return new static(self::changeWords($this->wire, $change));
    }

    /**
     * @param  array<string, mixed>  $wire
     * @param  callable(mixed): mixed  $change
     * @return array<string, mixed>
     */
    private static function changeWords(array $wire, callable $change): array
    {
        $given = ['if' => [1, 2], 'match' => [1, 2], 'or' => [0, 1]][$wire['$op'] ?? ''] ?? [];
        $one = fn (mixed $value) => is_array($value) ? self::changeWords($value, $change) : (is_string($value) ? $change($value) : $value);
        foreach ($given as $i) {
            $value = $wire['args'][$i] ?? null;
            if ($value !== null) {
                $wire['args'][$i] = $value instanceof stdClass ? (object) array_map($one, (array) $value) : $one($value);
            }
        }

        return $wire;
    }

    /** @param array<string, mixed> $wire */
    final protected function __construct(private readonly array $wire) {}

    public static function path(string $path): static
    {
        if (! preg_match(self::PATH, $path)) {
            throw new PixavelException("`{$path}` is not a path. Write it like `state.form.name` or `item.id`; for more, use Expr or the server.");
        }

        return new static(['$' => $path]);
    }

    public static function all(mixed ...$conditions): static
    {
        return static::op('and', ...$conditions);
    }

    public static function any(mixed ...$conditions): static
    {
        return static::op('or', ...$conditions);
    }

    public function is(mixed $value): static
    {
        return static::op('eq', $this, $value);
    }

    public function isNot(mixed $value): static
    {
        return static::op('ne', $this, $value);
    }

    public function above(mixed $value): static
    {
        return static::op('gt', $this, $value);
    }

    public function below(mixed $value): static
    {
        return static::op('lt', $this, $value);
    }

    /** @param array<mixed>|Expr $values One of these, or an entry of a list in state. */
    public function in(array|Expr $values): static
    {
        return static::op('in', $this, $values);
    }

    /** null, '', [], 0 and false are all empty. */
    public function isEmpty(): static
    {
        return static::op('not', $this);
    }

    public function isNotEmpty(): static
    {
        return static::op('not', $this->isEmpty());
    }

    public function count(): static
    {
        return static::op('count', $this);
    }

    /** This value, or another when it is empty. */
    public function or(mixed $fallback): static
    {
        return static::op('or_else', $this, $fallback);
    }

    public function then(mixed $yes, mixed $no = null): static
    {
        return static::op('if', $this, $yes, $no);
    }

    /** @param array<string|int, mixed> $cases */
    public function match(array $cases, mixed $default = null): static
    {
        // An object on the wire even when the keys are 0, 1, 2.
        return new static(['$op' => 'match', 'args' => [$this->wire, (object) array_map(self::compile(...), $cases), self::compile($default)]]);
    }

    /* Small sums, for a total while somebody types. What counts is what your server works out. */

    public function plus(mixed $other): static
    {
        return static::op('add', $this, $other);
    }

    public function minus(mixed $other): static
    {
        return static::op('sub', $this, $other);
    }

    public function times(mixed $other): static
    {
        return static::op('mul', $this, $other);
    }

    /** Divided by nothing is 0. */
    public function dividedBy(mixed $other): static
    {
        return static::op('div', $this, $other);
    }

    public function round(int $digits = 0): static
    {
        return static::op('round', $this, $digits);
    }

    /**
     * Over a list: `Expr::path('state.lines')->sum('qty', 'price')` multiplies the two in
     * every entry and adds that up. Without a field it adds up the entries themselves.
     */
    public function sum(string ...$fields): static
    {
        return static::op('sum', $this, ...$fields);
    }

    /** `date`, `datetime`, `time`, `number`, or a kind the app adds itself. */
    public function format(string $kind): static
    {
        return static::op('format', $this, $kind);
    }

    /** An operation by name, also one the app adds: `Expr::op('total', '{{state.lines}}', 'price')`. */
    public static function op(string $name, mixed ...$args): static
    {
        return new static(['$op' => $name, 'args' => array_map(self::compile(...), array_values($args))]);
    }

    /** Any PHP value as it goes on the wire. */
    public static function compile(mixed $value): mixed
    {
        return match (true) {
            $value instanceof self => $value->wire,
            $value instanceof BackedEnum => $value->value,
            is_string($value) => self::text($value),
            is_array($value) => array_map(self::compile(...), $value),
            $value === null, is_scalar($value) => $value,
            default => throw new PixavelException('A page can only hold plain values, not '.get_debug_type($value).'.'),
        };
    }

    /** @return string|array<string, mixed> */
    private static function text(string $text): string|array
    {
        if (! str_contains($text, '{{')) {
            return $text;
        }

        $parts = [];
        foreach (preg_split('/\{\{\s*(.*?)\s*\}\}/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $i => $part) {
            if ($i % 2 === 1) {
                $parts[] = self::path($part)->wire;
            } elseif ($part !== '') {
                $parts[] = $part;
            }
        }

        // A lone `{{path}}` keeps the value's own type instead of becoming text.
        return count($parts) === 1 ? $parts[0] : ['$t' => $parts];
    }
}
