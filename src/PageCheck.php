<?php

namespace Pixavel;

use Pixavel\Exceptions\PixavelException;

/**
 * Finds the mistakes that would otherwise be a blank or a crash on somebody's phone.
 *
 * @internal
 */
final class PageCheck
{
    /** @var list<string> */
    private array $roots = ['state', 'shared', 'params', 'event', 'item', 'index'];

    /**
     * @param  list<string>  $state
     * @param  list<string>  $shared
     */
    public function __construct(private readonly string $page, private readonly array $state, private readonly array $shared) {}

    /** @param array<string, mixed> $wire */
    public function run(array $wire): void
    {
        if (! preg_match('/^[A-Za-z0-9._-]+$/', $this->page)) {
            throw new PixavelException("A page cannot be called `{$this->page}`: use letters, digits, dots and dashes.");
        }

        unset($wire['state']);
        $this->names($wire);
        $this->paths($wire);
        $this->lists($wire['body'], true);
        unset($wire['body']);
        $this->lists($wire, false);
    }

    /**
     * What each(as: ...) calls its entries.
     *
     * @param  array<mixed>  $wire
     */
    private function names(array $wire): void
    {
        if (($wire['type'] ?? null) === 'each' && isset($wire['props']['as'])) {
            array_push($this->roots, $wire['props']['as'], $wire['props']['as'].'_index');
        }
        foreach ($wire as $value) {
            if (is_array($value)) {
                $this->names($value);
            }
        }
    }

    /** @param array<mixed> $wire */
    private function paths(array $wire): void
    {
        foreach ($wire as $key => $value) {
            // The cases of a match are an object, so that 0 and 1 stay keys.
            $value = is_object($value) ? (array) $value : $value;

            if ($key === '$' && is_string($value)) {
                $this->path($value);
            } elseif (in_array($key, ['model', 'path', 'into', 'loading'], true)) {
                // Where something is written. With an index in it, the start is still text.
                $start = is_array($value) ? ($value['$t'][0] ?? null) : $value;
                if (is_string($start) && preg_match('/^(state|shared)\./', $start)) {
                    $this->path($start);
                }
            }
            if (is_array($value)) {
                $this->paths($value);
            }
        }
    }

    private function path(string $path): void
    {
        [$root, $name] = array_pad(explode('.', $path, 3), 2, null);

        if (! in_array($root, $this->roots, true)) {
            throw new PixavelException("{$this->page}: `{$path}` starts with `{$root}`, which is none of ".implode(', ', $this->roots).'.');
        }
        if ($root === 'state' && ! in_array($name, $this->state, true)) {
            throw new PixavelException("{$this->page}: `{$path}` is used, but there is no `{$name}` in state() and no field of that name.");
        }
        if ($root === 'shared' && ! in_array($name, $this->shared, true)) {
            throw new PixavelException("{$this->page}: `{$path}` is used but Pixavel::shared() has no `{$name}`.");
        }
    }

    /** Pieces as high as what is in them, so a list inside would have no height. */
    private const NATURAL = ['row', 'wrap', 'card', 'scroll', 'each', 'tile', 'empty', 'list', 'steps', 'table', 'carousel', 'cover'];

    /**
     * A list scrolls by itself, so it needs the height that only the page or a sheet has.
     *
     * @param  array<mixed>  $wire
     */
    private function lists(array $wire, bool $fits): void
    {
        $type = $wire['type'] ?? null;
        if (($type === 'list' || $type === 'table') && isset($wire['props']['url']) && ! $fits) {
            throw new PixavelException("{$this->page}: a {$type} from an endpoint can only be the body or a sheet, or sit in their columns and tabs. Elsewhere, load a few rows into state and use ".($type === 'list' ? 'each().' : 'an Expr.'));
        }
        foreach ($wire as $key => $value) {
            if (! is_array($value)) {
                continue;
            }
            if ($key === 'node') {
                $this->lists($value, true);

                continue;
            }
            foreach ($key === 'children' ? $value : [$value] as $child) {
                if (is_array($child)) {
                    $this->lists($child, $fits && $key === 'children' && ! in_array($type, self::NATURAL, true));
                }
            }
        }
    }
}
