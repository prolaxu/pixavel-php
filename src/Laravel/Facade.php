<?php

namespace Pixavel\Laravel;

use Illuminate\Support\Facades\Facade as BaseFacade;
use Pixavel\Pixavel;

/**
 * @method static Pixavel register(string ...$pages)
 * @method static Pixavel app(\Pixavel\App $app)
 * @method static Pixavel shared(array<string, mixed> $state, list<string> $keep = [])
 * @method static Pixavel translate(callable $translate)
 * @method static void changed(string ...$topics)
 *
 * @see Pixavel
 */
class Facade extends BaseFacade
{
    protected static function getFacadeAccessor(): string
    {
        return Pixavel::class;
    }
}
