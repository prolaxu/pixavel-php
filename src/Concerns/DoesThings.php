<?php

namespace Pixavel\Concerns;

use Pixavel\Action;
use Pixavel\Build;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Ui;

/**
 * Actions written on the piece itself, in the order they happen:
 *
 *   Ui::button('Delete')->ask('Delete it?')->delete('api/offers/{{params.id}}')->success('Deleted')->back()
 *
 * They run on a tap; for a toggle, select or another choice when it changes, and for a
 * field or steps() when it is done. What stands after a request runs only when that has
 * worked, and reads the answer as `{{event}}`. A button shows that it is busy by itself.
 *
 * For anything else, such as a catch(), there is onTap() with {@see Action}.
 */
trait DoesThings
{
    /** @var list<Action> */
    private array $steps = [];

    /**
     * Sends every field around it that is named with one word, once all of them are right.
     *
     * @param  array<string, mixed>  $with
     */
    public function submit(string $url, string $method = 'POST', array $with = []): static
    {
        return $this->step(Action::submit($url, $method, $with));
    }

    /** @param array<string, mixed>|Expr|string $body */
    public function post(string $url, array|Expr|string $body = []): static
    {
        return $this->step(Action::post($url, $body));
    }

    /** @param array<string, mixed>|Expr|string $body */
    public function put(string $url, array|Expr|string $body = []): static
    {
        return $this->step(Action::put($url, $body));
    }

    public function delete(string $url): static
    {
        return $this->step(Action::delete($url));
    }

    /** Asks first. Nothing after it happens on a no. */
    public function ask(string $title, ?string $message = null, ?string $yes = null, ?string $no = null, bool $danger = false): static
    {
        return $this->step(Action::confirm($title, $message, $yes, $no, $danger));
    }

    public function success(string $message): static
    {
        return $this->step(Action::toast($message, Tone::Success));
    }

    /** @param array<string, mixed> $params */
    public function opens(string $page, array $params = [], bool $replace = false): static
    {
        return $this->step(Action::navigate($page, $params, $replace));
    }

    /** Closes the popup on top, or else the page. */
    public function back(mixed $result = null): static
    {
        return $this->step(Action::back($result));
    }

    /** Loads a list on this page again, or all of them. */
    public function refresh(?string $list = null): static
    {
        return $this->step(Action::refresh($list));
    }

    /** Changes state: `->set('step', 2)`, `->set('qty', Expr::path('state.qty')->plus(1))`. */
    public function set(string $path, mixed $value): static
    {
        return $this->step(Action::set($path, $value));
    }

    /** On when it was off or empty, and off otherwise. */
    public function toggle(string $path): static
    {
        return $this->step(Action::toggle($path));
    }

    /** Adds an entry to a list in state. */
    public function append(string $path, mixed $value): static
    {
        return $this->step(Action::append($path, $value));
    }

    /** Takes an entry out of a list in state: in a row, that row. */
    public function remove(string $path, int|string $index = '{{index}}'): static
    {
        return $this->step(Action::remove($path, $index));
    }

    /** Puts an entry of a list one place up (-1) or down (1). */
    public function move(string $path, int $by, int|string $index = '{{index}}'): static
    {
        return $this->step(Action::move($path, $by, $index));
    }

    /** @param Node|list<Node> $content */
    public function sheet(Node|array $content, bool $confirmLeave = false): static
    {
        return $this->step(Action::sheet(is_array($content) ? Ui::stack($content) : $content, $confirmLeave));
    }

    /** @param Node|list<Node> $content */
    public function dialog(Node|array $content, string|Expr|null $title = null, bool $full = false, bool $confirmLeave = false): static
    {
        return $this->step(Action::dialog(is_array($content) ? Ui::stack($content) : $content, $title, $full, $confirmLeave));
    }

    /** @param array<string, mixed> $shared */
    public function signIn(array $shared = [], ?string $refreshUrl = null): static
    {
        return $this->step(Action::signIn(shared: $shared, refreshUrl: $refreshUrl));
    }

    public function signOut(): static
    {
        return $this->step(Action::signOut());
    }

    /**
     * Something only the app can do, such as `->native('open', ['url' => 'tel:…'])`.
     *
     * @param  array<string, mixed>  $args
     */
    public function native(string $name, array $args = []): static
    {
        return $this->step(Action::native($name, $args));
    }

    /** Reads a barcode or QR code into state. The app needs `pixavel_scanner` for it. */
    public function scan(string $into): static
    {
        return $this->step(Action::scan()->into($into, null));
    }

    /** Any other action, at its place in the order. */
    public function then(Action ...$actions): static
    {
        return $this->step(...$actions);
    }

    private function step(Action ...$actions): static
    {
        return $this->copy(fn (self $n) => $n->steps = [...$n->steps, ...array_values($actions)]);
    }

    private function eventOfSteps(): string
    {
        return match ($this->type) {
            'field', 'steps' => 'submit',
            'toggle', 'check', 'select', 'chips', 'radio', 'date', 'time', 'lookup', 'slider', 'counter', 'file', 'photo', 'signature', 'place' => 'change',
            default => 'tap',
        };
    }

    /** This piece with its steps where every other action is. */
    private function withSteps(Build $build): static
    {
        if ($this->steps === []) {
            return $this;
        }
        $event = $this->eventOfSteps();
        $hasRequest = array_filter($this->steps, fn (Action $a) => $a->isRequest()) !== [];
        // A second change must not get lost because the first is still on its way.
        $busy = $hasRequest && $event !== 'change'
            ? $build->busy(json_encode([Expr::compile($this->props['label'] ?? null), array_map(fn (Action $a) => $a->address(), $this->steps)], JSON_THROW_ON_ERROR))
            : null;

        $steps = self::inOrder($this->steps, $busy);
        if (array_filter($this->steps, fn (Action $a) => $a->sendsFields()) !== []) {
            // Nobody wants to be asked "Save?" and then hear that a field is empty.
            $steps[0] = $steps[0]->validate();
        }

        $copy = $this->on($event, ...($this->on[$event] ?? []), ...$steps);
        $showsBusy = $busy !== null && in_array($this->type, ['button', 'steps'], true) && ($this->props['loading'] ?? null) === null;

        return $showsBusy ? $copy->prop('loading', Expr::path($busy)) : $copy;
    }

    /**
     * What stands after a request is put into its then(), where the answer is.
     *
     * @param  list<Action>  $steps
     * @return list<Action>
     */
    private static function inOrder(array $steps, ?string $busy): array
    {
        foreach ($steps as $i => $step) {
            if ($step->isRequest()) {
                $step = $step->then(...self::inOrder(array_slice($steps, $i + 1), null));

                return [...array_slice($steps, 0, $i), $busy === null ? $step : $step->loading($busy)];
            }
        }

        return $steps;
    }
}
