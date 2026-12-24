<?php

namespace Pixavel;

use Pixavel\Exceptions\PixavelException;

/**
 * One page of the app.
 *
 * A page describes the UI and nothing else: rows and records come from your normal API
 * when it opens. That is what lets the app keep the page and open it again without a
 * request, so never put a user's data in body().
 */
abstract class Page
{
    /** The version of ../spec this writes. */
    public const SCHEMA = 1;

    /** Unique, e.g. `offers` or `crm.leads`. */
    abstract public function name(): string;

    abstract public function title(): string|Expr;

    abstract public function body(): Node;

    /** The ability a user needs to open it, or null for everyone who can reach the endpoint. */
    public function permission(): ?string
    {
        return null;
    }

    /** Whether it opens before anybody has signed in, in an app with {@see App::login()}. */
    public function guest(): bool
    {
        return false;
    }

    /**
     * Everything `state.…` may name, with its first value.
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
     * @return list<Action>
     */
    public function onLoad(): array
    {
        return [];
    }

    /**
     * Buttons in the app bar.
     *
     * @return list<Node>
     */
    public function actions(): array
    {
        return [];
    }

    /** Ask before somebody leaves with changes they did not save. */
    public function confirmLeave(): bool
    {
        return false;
    }

    /** Seconds after which everything loads again, while the page is in front. */
    public function every(): ?int
    {
        return null;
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
        $state = $this->state();
        if (($this->every() ?? 5) < 5) {
            throw new PixavelException("{$this->name()}: every() is in seconds and at least 5, or the phones will wear your server out.");
        }

        $wire = array_filter([
            'schema' => self::SCHEMA,
            'name' => $this->name(),
            'title' => Expr::compile($this->title()),
            'state' => $state,
            'onLoad' => array_map(fn (Action $a) => $a->toArray(), $this->onLoad()),
            'every' => $this->every(),
            'confirmLeave' => $this->confirmLeave() ?: null,
            'options' => $this->options(),
            'actions' => array_map(fn (Node $n) => $n->toArray(), $this->actions()),
            'body' => $this->body()->toArray(),
            'footer' => $this->footer()?->toArray(),
        ], fn ($v) => $v !== null && $v !== []);

        (new PageCheck($this->name(), [...array_map(strval(...), array_keys($state)), 'errors'], $shared))->run($wire);

        return $wire;
    }
}
