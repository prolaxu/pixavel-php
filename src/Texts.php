<?php

namespace Pixavel;

/**
 * Puts what people read into their language, wherever a page becomes JSON. The page itself
 * is written in one language, and says nothing about others.
 *
 * What comes from your API, and names of state, pages and icons, are not touched.
 *
 * @internal
 */
final class Texts
{
    /** Props and arguments that hold words, in all pieces and actions. */
    private const WORDS = ['text', 'label', 'labels', 'series', 'hint', 'helper', 'title', 'subtitle', 'message', 'messages', 'yes', 'no', 'suffix', 'done', 'next', 'previous'];

    /** What the app says by itself, as in spec/words.json. `:n` is a number or a day. */
    public const OF_APP = [
        'Try again',
        'Something went wrong.',
        'No internet connection.',
        'Nothing here yet.',
        'Yes',
        'Cancel',
        'This page is not available.',
        'Update the app to open this page.',
        'This is required.',
        'This does not look right.',
        'Search',
        'Done',
        'Next',
        'Back',
        'Add',
        'Remove',
        'Leave without saving?',
        'Leave',
        'Stay',
        'Sort',
        'All',
        'Other',
        'Show more',
        'Please sign in again.',
        'Show',
        'Hide',
        'This has to be accepted.',
        'Enter an email address.',
        'Enter a number.',
        'Enter only digits.',
        'Enter :n digits.',
        'Enter an address that starts with https://.',
        'The two are not the same.',
        'This has to be after :n.',
        'This has to be before :n.',
        'At least :n.',
        'Choose at least :n.',
        'At least :n characters.',
        'At most :n.',
        'Choose at most :n.',
        'At most :n characters.',
    ];

    /** @var (callable(string): string)|null */
    private static $translate = null;

    /** @param (callable(string): string)|null $translate */
    public static function with(?callable $translate, callable $do): mixed
    {
        $before = self::$translate;
        self::$translate = $translate;
        try {
            return $do();
        } finally {
            self::$translate = $before;
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function in(array $values): array
    {
        if (self::$translate === null) {
            return $values;
        }
        foreach ($values as $name => $value) {
            if (in_array($name, self::WORDS, true)) {
                $values[$name] = self::one($value);
            } elseif (is_array($value) && in_array($name, ['options', 'columns'], true)) {
                $values[$name] = array_map(fn ($entry) => is_array($entry) ? self::in($entry) : $entry, $value);
            }
        }

        return $values;
    }

    /** @return array<string, string> What the app says by itself, where this language has it. */
    public static function ofApp(): array
    {
        $said = array_combine(self::OF_APP, array_map(self::one(...), self::OF_APP));

        return array_filter($said, fn (mixed $own, string $english) => $own !== $english, ARRAY_FILTER_USE_BOTH);
    }

    public static function one(mixed $value): mixed
    {
        return match (true) {
            self::$translate === null => $value,
            is_array($value) => array_map(self::one(...), $value),
            $value instanceof Expr => $value->withWords(self::one(...)),
            // `{{item.name}}` alone is somebody's data.
            is_string($value) && preg_match('/\pL/u', (string) preg_replace('/\{\{.*?\}\}/', '', $value)) === 1 => (self::$translate)($value),
            default => $value,
        };
    }
}
