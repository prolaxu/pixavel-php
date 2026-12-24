<?php

namespace Pixavel\Concerns;

use Pixavel\Build;
use Pixavel\Exceptions\PixavelException;
use Pixavel\Expr;
use Pixavel\Ui;

/**
 * What fields, selects, toggles and the like share.
 *
 * A control named with one word, `Ui::field('name')`, keeps its value in `state.name`,
 * brings that state along, and is sent by submit(). One with a whole path, such as
 * `state.form.name` or `shared.cart`, leaves all three to you.
 */
trait IsControl
{
    private const CONTROLS = ['field', 'select', 'chips', 'radio', 'date', 'time', 'toggle', 'check', 'slider', 'counter', 'lookup', 'file', 'photo', 'signature', 'place'];

    /** Pieces that keep something in state which is no part of a form. */
    private const NOT_SENT = ['table', 'steps', 'tabs'];

    private mixed $first = null;

    private bool $isSent = true;

    /** What it holds when the page opens. */
    public function default(mixed $value): static
    {
        if ($this->shortName() === null) {
            throw new PixavelException("default() is for a control named with one word. `{$this->model}` gets its first value where you declare it.");
        }

        return $this->copy(fn (self $n) => $n->first = $value);
    }

    /** It is there and works, but submit() leaves it out. */
    public function notSent(): static
    {
        return $this->copy(fn (self $n) => $n->isSent = false);
    }

    /** @param Expr|null $when Only while this holds. */
    public function required(?Expr $when = null): static
    {
        return $this->rule($when === null ? 'required' : $when->then('required'), first: true);
    }

    /** For a tick that has to be given, as for terms. */
    public function accepted(): static
    {
        return $this->rule('accepted');
    }

    /** At least this: characters of a text, the amount of a number, choices, or the first day. */
    public function min(int|float|string|Expr $min): static
    {
        return $this->limit('min', $min);
    }

    public function max(int|float|string|Expr $max): static
    {
        return $this->limit('max', $max);
    }

    /** The same as another field, such as a password typed twice. */
    public function same(string $field): static
    {
        return $this->rule('same:{{'.self::readable($field).'}}');
    }

    /** Later than another field, or than a day such as `2027-01-01`. */
    public function after(string $field): static
    {
        return $this->rule('after:'.self::dayOrField($field));
    }

    public function before(string $field): static
    {
        return $this->rule('before:'.self::dayOrField($field));
    }

    /** A rule by name: `integer`, `digits:4`, `url`, or one of the app's. */
    public function rule(string|Expr $rule, bool $first = false): static
    {
        $this->mustBeControl('rule()');
        Ui::checkRules([$rule]);
        $rules = $this->props['rules'] ?? [];

        return $this->prop('rules', $first ? [$rule, ...$rules] : [...$rules, $rule]);
    }

    /**
     * What submit() sends of this piece and all in it, but not of popups.
     *
     * @internal
     *
     * @return array<string, Expr>
     */
    public function sent(): array
    {
        $sent = array_merge([], ...array_map(fn (self $n) => $n->sent(), [...$this->children, ...array_merge(...array_values($this->slots))]));
        $name = $this->shortName();
        if ($name === null || ! $this->isSent || in_array($this->type, self::NOT_SENT, true)) {
            return $sent;
        }
        // These keep the whole record, and an API wants to know which one it is.
        $isRecord = in_array($this->type, ['lookup', 'file', 'photo', 'signature'], true) && ! ($this->props['multiple'] ?? false);

        return [$name => Expr::path("state.{$name}".($isRecord ? '.'.($this->props['key'] ?? 'id') : '')), ...$sent];
    }

    /** `name` of a control that is called just that, and null with a whole path. */
    private function shortName(): ?string
    {
        return $this->model !== null && ! str_contains($this->model, '.') ? $this->model : null;
    }

    private function bringState(Build $build): void
    {
        if (($name = $this->shortName()) !== null) {
            $build->add($name, $this->first ?? $this->firstValue());
        }
    }

    private function firstValue(): mixed
    {
        $isMultiple = (bool) ($this->props['multiple'] ?? false);

        return match ($this->type) {
            'toggle', 'check' => false,
            'slider', 'counter' => is_numeric($this->props['min'] ?? null) ? $this->props['min'] : 0,
            'steps' => 1,
            'table' => [],
            'select', 'chips' => $isMultiple ? [] : '',
            'lookup', 'file', 'photo' => $isMultiple ? [] : null,
            'field', 'radio', 'date', 'time' => '',
            default => null,
        };
    }

    private function limit(string $end, int|float|string|Expr $value): static
    {
        $this->mustBeControl("{$end}()");

        // These cannot be set wrong in the first place.
        return in_array($this->type, ['slider', 'counter', 'date'], true)
            ? $this->prop($end, $value)
            : ($value instanceof Expr
                ? throw new PixavelException("{$end}() of a {$this->type} takes a number, or text such as `{{state.least}}`.")
                : $this->rule("{$end}:{$value}"));
    }

    private function mustBeControl(string $what): void
    {
        if (! in_array($this->type, self::CONTROLS, true) && $this->model === null) {
            throw new PixavelException("{$what} is for fields and other controls, and this is a {$this->type}.");
        }
    }

    private static function dayOrField(string $field): string
    {
        return preg_match('/^\d{4}-\d\d-\d\d$/', $field) ? $field : '{{'.self::readable($field).'}}';
    }

    /** One word means `state.word`; a path stays as it is. */
    private static function readable(string $path): string
    {
        return str_contains($path, '.') ? $path : "state.{$path}";
    }
}
