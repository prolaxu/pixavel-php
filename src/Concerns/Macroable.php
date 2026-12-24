<?php

namespace Pixavel\Concerns;

use BadMethodCallException;
use Closure;

/**
 * Lets an app add methods of its own, as Laravel's macros do:
 *
 *   Ui::macro('price', fn ($amount) => Ui::piece('price', ['amount' => $amount]));
 *   Ui::price('{{item.price}}');
 *
 * On an object, `$this` in the closure is that object.
 */
trait Macroable
{
    /** @var array<string, Closure> */
    private static array $macros = [];

    public static function macro(string $name, Closure $make): void
    {
        if (method_exists(self::class, $name)) {
            throw new BadMethodCallException(self::class."::{$name}() exists already. Extend the class to change it.");
        }
        self::$macros[$name] = $make;
    }

    /** @param array<mixed> $arguments */
    public static function __callStatic(string $name, array $arguments): mixed
    {
        return self::find($name)(...$arguments);
    }

    /** @param array<mixed> $arguments */
    public function __call(string $name, array $arguments): mixed
    {
        return (self::find($name)->bindTo($this, static::class) ?? self::find($name))(...$arguments);
    }

    private static function find(string $name): Closure
    {
        return self::$macros[$name] ?? throw new BadMethodCallException(self::class."::{$name}() does not exist. Add it with macro().");
    }
}
