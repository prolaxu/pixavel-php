<?php

namespace Pixavel\Concerns;

use Pixavel\Exceptions\PixavelException;
use ReflectionClass;

/**
 * Settings of a page as public properties: `public string $title = 'Offers';`.
 *
 * They are looked up and not declared here, so that a page may have properties of its own
 * by these names as long as they are not public.
 *
 * @internal
 */
trait HasSettings
{
    /**
     * @template T of string|bool|int|null
     *
     * @param  T  $default
     * @return T|string|bool|int
     */
    private function setting(string $name, string $type, string|bool|int|null $default): string|bool|int|null
    {
        $class = new ReflectionClass($this);
        if (! $class->hasProperty($name) || ! $class->getProperty($name)->isPublic() || ! isset($this->{$name})) {
            return $default;
        }
        $value = $this->{$name};

        return is_scalar($value) && ! is_float($value) && get_debug_type($value) === $type
            ? $value
            : throw new PixavelException($class->getName()."::\${$name} has to be a {$type}, and not ".get_debug_type($value).'.');
    }

    /** @return array<string> */
    private function topics(): array
    {
        $class = new ReflectionClass($this);
        $topics = $class->hasProperty('listen') && $class->getProperty('listen')->isPublic() ? $this->listen ?? [] : [];

        return is_array($topics) ? array_map(strval(...), $topics) : throw new PixavelException($class->getName().'::$listen has to be an array of topics.');
    }

    /** `offer-form` for a class called OfferFormPage. */
    private function nameOfClass(): string
    {
        $class = new ReflectionClass($this);
        if ($class->isAnonymous()) {
            throw new PixavelException('A page without a class name needs `public string $name`.');
        }
        $words = preg_replace(['/(?<=.)Page$/', '/(?<=[a-z\d])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/'], ['', '-'], $class->getShortName());

        return strtolower((string) $words);
    }

    /** A page that everybody may open because of a slip of the pen is not found by looking at it. */
    private function mustNotMisspellPermission(): void
    {
        foreach ((new ReflectionClass($this))->getProperties() as $property) {
            $name = $property->getName();
            if ($name !== 'permission' && levenshtein(strtolower($name), 'permission') <= 2) {
                throw new PixavelException($this::class."::\${$name} does nothing. Did you mean \$permission?");
            }
        }
        if (property_exists($this, 'permission') && ! (new ReflectionClass($this))->getProperty('permission')->isPublic() && is_string($this->permission ?? null)) {
            throw new PixavelException($this::class.'::$permission has to be public, or the page is open to everybody.');
        }
    }
}
